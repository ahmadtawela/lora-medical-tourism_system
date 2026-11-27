<?php

namespace App\Http\Resources;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Invoice */
class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $patient = $this->patient;
        $status = $this->status;

        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'patient' => $patient ? [
                'id' => $patient->id,
                'name' => $patient->name,
            ] : null,
            'operation_type' => $this->operation_type,
            'total_amount' => (float) $this->total_amount,
            'cost_amount' => (float) $this->cost_amount,
            'paid_amount' => (float) $this->paid_amount,
            'remaining_amount' => (float) $this->remaining_amount,
            'status' => $status?->value,
            'status_label' => $status?->label() ?? 'غير محددة',
            // نسبة السداد الظاهرة في شريط التقدم بصفحة تفاصيل الفاتورة
            'payment_percentage' => $this->total_amount > 0
                ? (int) round(((float) $this->paid_amount / (float) $this->total_amount) * 100)
                : 0,
            'issue_date' => $this->issue_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'pending_payment' => $this->whenLoaded('pendingPayment', function () {
                return $this->pendingPayment ? [
                    'amount' => (float) $this->pendingPayment->amount,
                    'status' => $this->pendingPayment->status,
                ] : null;
            }),
            'latest_payment' => $this->whenLoaded('latestPayment', function () {
                return $this->latestPayment ? [
                    'amount' => (float) $this->latestPayment->amount,
                    'status' => $this->latestPayment->status,
                    'status_label' => $this->latestPayment->statusLabel(),
                ] : null;
            }),
        ];
    }
}
