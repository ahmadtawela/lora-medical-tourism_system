<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\InvoicePayment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InvoicePayment */
class InvoicePaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $invoice = $this->relationLoaded('invoice') ? $this->invoice : null;
        $patient = $invoice && $invoice->relationLoaded('patient') ? $invoice->patient : null;

        return [
            'id' => $this->id,
            'amount' => (float) $this->amount,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'receipt_name' => $this->receipt_name,
            'receipt_url' => $request->user() instanceof Admin
                ? route('admin.invoice-payments.receipt', ['invoicePayment' => $this->id], false)
                : null,
            'invoice' => $invoice ? [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'remaining_amount' => (float) $invoice->remaining_amount,
                'patient' => $patient ? [
                    'id' => $patient->id,
                    'name' => $patient->name,
                ] : null,
            ] : null,
            'submitted_at' => $this->created_at?->toDateTimeString(),
            'reviewed_at' => $this->reviewed_at?->toDateTimeString(),
        ];
    }
}
