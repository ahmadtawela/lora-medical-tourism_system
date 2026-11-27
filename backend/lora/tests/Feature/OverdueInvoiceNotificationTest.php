<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OverdueInvoiceNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_an_unpaid_overdue_invoice_immediately_creates_an_admin_alert(): void
    {
        NotificationFacade::fake();
        $patient = Patient::factory()->create();
        Sanctum::actingAs(Admin::factory()->create());

        $response = $this->postJson('/api/admin/invoices', [
            'patient_id' => $patient->id,
            'operation_type' => 'زراعة الأسنان',
            'total_amount' => 1000,
            'cost_amount' => 600,
            'paid_amount' => 200,
            'due_date' => now()->toDateString(),
            'status' => 'overdue',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('notifications', [
            'type' => 'payment_overdue',
            'related_patient_id' => $patient->id,
            'related_invoice_id' => $response->json('id'),
            'is_read' => false,
        ]);
    }

    public function test_paid_overdue_invoice_does_not_create_an_alert(): void
    {
        NotificationFacade::fake();
        $patient = Patient::factory()->create();
        Sanctum::actingAs(Admin::factory()->create());

        $response = $this->postJson('/api/admin/invoices', [
            'patient_id' => $patient->id,
            'operation_type' => 'زراعة الأسنان',
            'total_amount' => 1000,
            'cost_amount' => 600,
            'paid_amount' => 1000,
            'due_date' => now()->toDateString(),
            'status' => 'overdue',
        ]);

        $response->assertCreated();
        $this->assertDatabaseCount('notifications', 0);
    }
}
