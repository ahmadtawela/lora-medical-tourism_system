<?php

namespace App\Observers;

use App\Enums\InvoiceStatus;
use App\Enums\NotificationType;
use App\Models\Invoice;
use App\Models\Notification;
use App\Notifications\PaymentOverdueReminder;

class InvoiceObserver
{
    public function created(Invoice $invoice): void
    {
        $this->ensureOverdueNotification($invoice);
    }

    public function updated(Invoice $invoice): void
    {
        if ($invoice->wasChanged('status') || $invoice->wasChanged('remaining_amount') || $invoice->wasChanged('due_date')) {
            $this->ensureOverdueNotification($invoice);
        }
    }

    private function ensureOverdueNotification(Invoice $invoice): void
    {
        if ($invoice->status !== InvoiceStatus::Overdue || (float) $invoice->remaining_amount <= 0) {
            return;
        }

        $alreadyNotified = Notification::where('related_invoice_id', $invoice->id)
            ->where('type', NotificationType::PaymentOverdue->value)
            ->exists();

        if ($alreadyNotified) {
            return;
        }

        $invoice->loadMissing('patient');
        if (! $invoice->patient) {
            return;
        }

        Notification::create([
            'type' => NotificationType::PaymentOverdue,
            'title' => "فاتورة {$invoice->invoice_number} متأخرة - {$invoice->patient->name} لم يسدد بعد",
            'related_patient_id' => $invoice->patient_id,
            'related_invoice_id' => $invoice->id,
            'event_date' => $invoice->due_date,
        ]);

        $invoice->patient->notify(new PaymentOverdueReminder($invoice));
    }
}
