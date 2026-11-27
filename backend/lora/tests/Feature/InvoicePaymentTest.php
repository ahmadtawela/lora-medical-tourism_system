<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\NotificationType;
use App\Models\Admin;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InvoicePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_submits_a_partial_payment_with_a_private_receipt_without_changing_the_invoice_balance(): void
    {
        Notification::fake();
        Storage::fake('payments');
        $patient = Patient::factory()->create();
        $invoice = Invoice::factory()->for($patient)->create([
            'total_amount' => 1000,
            'paid_amount' => 100,
            'due_date' => now()->addWeek()->toDateString(),
        ]);
        Sanctum::actingAs($patient);

        $response = $this->postJson("/api/patient/invoices/{$invoice->id}/payments", [
            'amount' => '250.50',
            'receipt' => UploadedFile::fake()->image('transfer.png'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('amount', 250.5)
            ->assertJsonPath('status', InvoicePayment::STATUS_PENDING);

        $payment = InvoicePayment::firstOrFail();
        Storage::disk('payments')->assertExists($payment->receipt_path);
        $this->assertSame('100.00', $invoice->fresh()->paid_amount);
        $this->assertSame('900.00', $invoice->fresh()->remaining_amount);
        $this->getJson('/api/patient/invoices')
            ->assertOk()
            ->assertJsonPath('data.0.pending_payment.amount', 250.5);
        $this->assertDatabaseHas('notifications', [
            'type' => NotificationType::InvoicePaymentRequested->value,
            'related_patient_id' => $patient->id,
            'related_invoice_id' => $invoice->id,
            'is_read' => false,
        ]);
        Sanctum::actingAs(Admin::factory()->create());
        $this->getJson('/api/admin/notifications?filter=invoice_payment_requested')
            ->assertOk()
            ->assertJsonPath('data.0.type_label', 'طلب سداد جديد')
            ->assertJsonPath('data.0.patient.name', $patient->name)
            ->assertJsonPath('unread_count', 1);

        Sanctum::actingAs($patient);
        $this->postJson("/api/patient/invoices/{$invoice->id}/payments", [
            'amount' => '100',
            'receipt' => UploadedFile::fake()->image('second-transfer.png'),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('amount');

        $this->getJson("/api/admin/invoice-payments/{$payment->id}/receipt")->assertForbidden();
    }

    public function test_admin_approval_increases_paid_amount_and_reduces_the_invoice_balance(): void
    {
        Storage::fake('payments');
        $patient = Patient::factory()->create();
        $invoice = Invoice::factory()->for($patient)->create([
            'total_amount' => 1000,
            'paid_amount' => 100,
            'due_date' => now()->addWeek()->toDateString(),
        ]);
        $payment = $this->createPayment($invoice, 250);
        Sanctum::actingAs(Admin::factory()->create());

        $this->getJson('/api/admin/invoice-payments')
            ->assertOk()
            ->assertJsonPath('data.0.amount', 250)
            ->assertJsonPath('data.0.status', InvoicePayment::STATUS_PENDING);
        $this->getJson('/api/admin/invoice-payments?status=all')->assertOk();
        $this->get("/api/admin/invoice-payments/{$payment->id}/receipt")->assertOk();

        $this->postJson("/api/admin/invoice-payments/{$payment->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', InvoicePayment::STATUS_APPROVED);

        $this->assertSame('350.00', $invoice->fresh()->paid_amount);
        $this->assertSame('650.00', $invoice->fresh()->remaining_amount);
        $this->assertSame(InvoiceStatus::Partial, $invoice->fresh()->status);
    }

    public function test_admin_rejecting_a_payment_does_not_change_the_invoice_and_allows_a_new_request(): void
    {
        Notification::fake();
        Storage::fake('payments');
        $patient = Patient::factory()->create();
        $invoice = Invoice::factory()->for($patient)->create([
            'total_amount' => 1000,
            'paid_amount' => 0,
            'due_date' => now()->addWeek()->toDateString(),
        ]);
        $payment = $this->createPayment($invoice, 200);
        Sanctum::actingAs(Admin::factory()->create());

        $this->postJson("/api/admin/invoice-payments/{$payment->id}/reject")
            ->assertOk()
            ->assertJsonPath('data.status', InvoicePayment::STATUS_REJECTED);
        $this->assertSame('0.00', $invoice->fresh()->paid_amount);

        Sanctum::actingAs($patient);
        $this->postJson("/api/patient/invoices/{$invoice->id}/payments", [
            'amount' => '200',
            'receipt' => UploadedFile::fake()->image('new-transfer.png'),
        ])->assertCreated();
    }

    public function test_approval_of_the_full_remaining_amount_marks_the_invoice_paid(): void
    {
        Storage::fake('payments');
        $patient = Patient::factory()->create();
        $invoice = Invoice::factory()->for($patient)->create([
            'total_amount' => 1000,
            'paid_amount' => 400,
            'due_date' => now()->addWeek()->toDateString(),
        ]);
        $payment = $this->createPayment($invoice, 600);
        Sanctum::actingAs(Admin::factory()->create());

        $this->postJson("/api/admin/invoice-payments/{$payment->id}/approve")->assertOk();

        $this->assertSame('1000.00', $invoice->fresh()->paid_amount);
        $this->assertSame('0.00', $invoice->fresh()->remaining_amount);
        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
    }

    public function test_patient_cannot_submit_a_payment_for_another_patients_invoice_or_exceed_the_balance(): void
    {
        Storage::fake('payments');
        $patient = Patient::factory()->create();
        $otherPatientInvoice = Invoice::factory()->create([
            'total_amount' => 500,
            'paid_amount' => 0,
        ]);
        $ownedInvoice = Invoice::factory()->for($patient)->create([
            'total_amount' => 500,
            'paid_amount' => 450,
        ]);
        Sanctum::actingAs($patient);

        $payload = [
            'amount' => '100',
            'receipt' => UploadedFile::fake()->image('transfer.png'),
        ];
        $this->postJson("/api/patient/invoices/{$otherPatientInvoice->id}/payments", $payload)
            ->assertNotFound();
        $this->postJson("/api/patient/invoices/{$ownedInvoice->id}/payments", $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount');

        $this->assertDatabaseCount('invoice_payments', 0);
    }

    private function createPayment(Invoice $invoice, float $amount): InvoicePayment
    {
        $path = "receipts/{$invoice->id}-transfer.png";
        Storage::disk('payments')->put($path, 'proof');

        return $invoice->payments()->create([
            'amount' => $amount,
            'receipt_path' => $path,
            'receipt_name' => 'transfer.png',
            'status' => InvoicePayment::STATUS_PENDING,
        ]);
    }
}
