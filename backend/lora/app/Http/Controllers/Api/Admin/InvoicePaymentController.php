<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\InvoicePaymentResource;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Mime\MimeTypes;

class InvoicePaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = InvoicePayment::with(['invoice.patient', 'reviewer']);
        $status = $request->query('status');

        if ($status !== null && $status !== 'all') {
            abort_unless(in_array($status, [
                InvoicePayment::STATUS_PENDING,
                InvoicePayment::STATUS_APPROVED,
                InvoicePayment::STATUS_REJECTED,
            ], true), 422, 'حالة طلب السداد غير صحيحة.');
            $query->where('status', $status);
        }

        $payments = $query->latest()->paginate(min($request->integer('per_page', 20), 100));

        return response()->json([
            'data' => InvoicePaymentResource::collection($payments->items()),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    public function approve(Request $request, InvoicePayment $invoicePayment): InvoicePaymentResource
    {
        $payment = DB::transaction(function () use ($request, $invoicePayment) {
            $payment = InvoicePayment::query()->lockForUpdate()->findOrFail($invoicePayment->id);
            abort_unless($payment->status === InvoicePayment::STATUS_PENDING, 409, 'تمت مراجعة طلب السداد مسبقًا.');

            $invoice = Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);
            $amountCents = (int) round((float) $payment->amount * 100);
            $remainingCents = (int) round((float) $invoice->remaining_amount * 100);

            if ($amountCents > $remainingCents) {
                throw ValidationException::withMessages([
                    'amount' => 'مبلغ الطلب أكبر من المتبقي الحالي على الفاتورة. ارفض الطلب أو عدّل الفاتورة أولًا.',
                ]);
            }

            $totalCents = (int) round((float) $invoice->total_amount * 100);
            $paidCents = (int) round((float) $invoice->paid_amount * 100) + $amountCents;
            $invoice->paid_amount = $paidCents / 100;
            $invoice->status = match (true) {
                $paidCents >= $totalCents => InvoiceStatus::Paid,
                $invoice->status === InvoiceStatus::Overdue || $invoice->due_date?->isPast() => InvoiceStatus::Overdue,
                default => InvoiceStatus::Partial,
            };
            $invoice->save();

            $payment->update([
                'status' => InvoicePayment::STATUS_APPROVED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            return $payment->load('invoice.patient', 'reviewer');
        });

        return new InvoicePaymentResource($payment);
    }

    public function reject(Request $request, InvoicePayment $invoicePayment): InvoicePaymentResource
    {
        $payment = DB::transaction(function () use ($request, $invoicePayment) {
            $payment = InvoicePayment::query()->lockForUpdate()->findOrFail($invoicePayment->id);
            abort_unless($payment->status === InvoicePayment::STATUS_PENDING, 409, 'تمت مراجعة طلب السداد مسبقًا.');

            $payment->update([
                'status' => InvoicePayment::STATUS_REJECTED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            return $payment->load('invoice.patient', 'reviewer');
        });

        return new InvoicePaymentResource($payment);
    }

    public function receipt(InvoicePayment $invoicePayment): StreamedResponse
    {
        $disk = Storage::disk('payments');
        abort_unless($disk->exists($invoicePayment->receipt_path), 404, 'إيصال الدفع غير موجود.');

        $path = $invoicePayment->receipt_path;

        return response()->streamDownload(function () use ($disk, $path): void {
            $stream = $disk->readStream($path);
            abort_unless(is_resource($stream), 404, 'إيصال الدفع غير موجود.');

            fpassthru($stream);
            fclose($stream);
        }, $invoicePayment->receipt_name, [
                'Content-Type' => MimeTypes::getDefault()->getMimeTypes(pathinfo($invoicePayment->receipt_path, PATHINFO_EXTENSION))[0] ?? 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
