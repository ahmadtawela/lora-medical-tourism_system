<?php

namespace App\Http\Controllers\Api\Patient;

use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoicePaymentRequest;
use App\Http\Resources\InvoicePaymentResource;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class InvoicePaymentController extends Controller
{
    public function store(StoreInvoicePaymentRequest $request, Invoice $invoice): JsonResponse
    {
        $validated = $request->validated();
        $file = $request->file('receipt');
        $storedPath = null;

        try {
            $payment = DB::transaction(function () use ($request, $invoice, $validated, $file, &$storedPath) {
                $ownedInvoice = $request->user()->invoices()
                    ->whereKey($invoice->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) round((float) $ownedInvoice->remaining_amount * 100) <= 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'هذه الفاتورة مسددة بالكامل.',
                    ]);
                }

                if ($ownedInvoice->payments()->where('status', InvoicePayment::STATUS_PENDING)->exists()) {
                    throw ValidationException::withMessages([
                        'amount' => 'لديك طلب سداد قيد المراجعة لهذه الفاتورة. انتظر رد الإدارة قبل إرسال طلب آخر.',
                    ]);
                }

                $amountCents = (int) round((float) $validated['amount'] * 100);
                $remainingCents = (int) round((float) $ownedInvoice->remaining_amount * 100);
                if ($amountCents > $remainingCents) {
                    throw ValidationException::withMessages([
                        'amount' => 'مبلغ الدفعة أكبر من المبلغ المتبقي على الفاتورة.',
                    ]);
                }

                $storedPath = $file->store('receipts', 'payments');
                if (! is_string($storedPath)) {
                    throw new RuntimeException('تعذر حفظ إيصال التحويل.');
                }

                $payment = $ownedInvoice->payments()->create([
                    'amount' => $amountCents / 100,
                    'receipt_path' => $storedPath,
                    'receipt_name' => $file->getClientOriginalName(),
                    'status' => InvoicePayment::STATUS_PENDING,
                ]);

                Notification::create([
                    'type' => NotificationType::InvoicePaymentRequested,
                    'title' => sprintf(
                        'طلب سداد بقيمة %s دولار لفاتورة %s من %s يحتاج إلى اعتماد.',
                        number_format($amountCents / 100, 2, '.', ','),
                        $ownedInvoice->invoice_number,
                        $request->user()->name,
                    ),
                    'related_patient_id' => $request->user()->id,
                    'related_invoice_id' => $ownedInvoice->id,
                    'event_date' => now()->toDateString(),
                ]);

                return $payment;
            });
        } catch (Throwable $exception) {
            if (is_string($storedPath)) {
                Storage::disk('payments')->delete($storedPath);
            }

            throw $exception;
        }

        return response()->json(new InvoicePaymentResource($payment->load('invoice.patient')), 201);
    }
}
