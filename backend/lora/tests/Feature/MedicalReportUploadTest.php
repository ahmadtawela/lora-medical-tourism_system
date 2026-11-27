<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\MedicalReport;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MedicalReportUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_upload_saves_the_image_without_ocr_and_serves_it_through_authenticated_api(): void
    {
        Notification::fake();
        Storage::fake('reports');
        $patient = Patient::factory()->create();
        Sanctum::actingAs($patient);

        $response = $this->postJson('/api/patient/medical-reports', [
            'diagnosis_name' => 'تقرير تجريبي',
            'file' => UploadedFile::fake()->image('report.png'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('extracted_text', null);

        $report = MedicalReport::firstOrFail();
        $this->assertSame("/api/medical-reports/{$report->id}/file", $response->json('file_url'));
        $this->assertTrue(Storage::disk('reports')->exists($report->file_path));

        $this->get($response->json('file_url'))->assertOk();
    }

    public function test_admin_can_upload_a_pdf_that_appears_in_the_patients_reports(): void
    {
        Notification::fake();
        Storage::fake('reports');
        $patient = Patient::factory()->create();
        Sanctum::actingAs(Admin::factory()->create());

        $response = $this->postJson('/api/admin/medical-reports', [
            'patient_id' => $patient->id,
            'diagnosis_name' => 'تقرير تجريبي',
            'file' => UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'),
        ]);

        $response->assertCreated();
        $this->assertTrue(Storage::disk('reports')->exists(MedicalReport::firstOrFail()->file_path));

        Sanctum::actingAs($patient);
        $this->getJson('/api/patient/medical-reports')
            ->assertOk()
            ->assertJsonPath('data.0.id', $response->json('id'));
    }

    public function test_patient_can_delete_only_a_report_they_uploaded(): void
    {
        Storage::fake('reports');
        $patient = Patient::factory()->create();
        $report = MedicalReport::factory()->for($patient)->create([
            'uploaded_by_type' => 'patient',
            'uploaded_by_id' => $patient->id,
        ]);
        Storage::disk('reports')->put($report->file_path, 'private report');
        Sanctum::actingAs($patient);

        $this->deleteJson("/api/patient/medical-reports/{$report->id}")
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف التقرير الذي رفعته بنجاح.');

        $this->assertSoftDeleted($report);
        $this->assertTrue(Storage::disk('reports')->exists($report->file_path));
        $this->getJson('/api/patient/medical-reports')->assertJsonCount(0, 'data');

        Sanctum::actingAs(Admin::factory()->create());
        $this->getJson('/api/admin/medical-reports')->assertJsonCount(0, 'data');
    }

    public function test_patient_cannot_delete_a_report_uploaded_by_an_admin_or_another_patient(): void
    {
        $patient = Patient::factory()->create();
        $anotherPatient = Patient::factory()->create();
        $adminReport = MedicalReport::factory()->for($patient)->create([
            'uploaded_by_type' => 'admin',
            'uploaded_by_id' => 1,
        ]);
        $anotherPatientReport = MedicalReport::factory()->for($anotherPatient)->create([
            'uploaded_by_type' => 'patient',
            'uploaded_by_id' => $anotherPatient->id,
        ]);
        Sanctum::actingAs($patient);

        $this->deleteJson("/api/patient/medical-reports/{$adminReport->id}")->assertNotFound();
        $this->deleteJson("/api/patient/medical-reports/{$anotherPatientReport->id}")->assertNotFound();

        $this->assertNotSoftDeleted($adminReport);
        $this->assertNotSoftDeleted($anotherPatientReport);
    }

    public function test_admin_cannot_delete_restore_or_permanently_delete_a_patient_uploaded_report(): void
    {
        $patient = Patient::factory()->create();
        $report = MedicalReport::factory()->for($patient)->create([
            'uploaded_by_type' => 'patient',
            'uploaded_by_id' => $patient->id,
        ]);
        Sanctum::actingAs(Admin::factory()->create());

        $this->deleteJson("/api/admin/medical-reports/{$report->id}")->assertForbidden();
        $this->assertNotSoftDeleted($report);

        $report->delete();
        $this->patchJson("/api/admin/medical-reports/{$report->id}/restore")->assertForbidden();
        $this->deleteJson("/api/admin/medical-reports/{$report->id}/force")->assertForbidden();
        $this->assertSoftDeleted($report);
    }

    public function test_patient_upload_rejects_an_unsupported_file_type_with_an_arabic_field_error(): void
    {
        Sanctum::actingAs(Patient::factory()->create());

        $this->postJson('/api/patient/medical-reports', [
            'diagnosis_name' => 'تقرير تجريبي',
            'file' => UploadedFile::fake()->create('report.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'نوع الملف غير مسموح. يُرجى رفع ملف PDF أو JPG أو JPEG أو PNG.');
    }

    public function test_patient_upload_rejects_a_file_larger_than_ten_megabytes(): void
    {
        Sanctum::actingAs(Patient::factory()->create());

        $this->postJson('/api/patient/medical-reports', [
            'diagnosis_name' => 'تقرير تجريبي',
            'file' => UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf'),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'حجم الملف أكبر من الحد المسموح (10 ميجابايت).');
    }

    public function test_patient_cannot_read_another_patients_report_file(): void
    {
        Storage::fake('reports');
        $owner = Patient::factory()->create();
        $report = MedicalReport::factory()->for($owner)->create();
        Storage::disk('reports')->put($report->file_path, 'private report');

        Sanctum::actingAs(Patient::factory()->create());

        $this->get("/api/medical-reports/{$report->id}/file")->assertNotFound();
    }

    public function test_admin_can_read_a_patient_report_through_the_authenticated_file_endpoint(): void
    {
        Storage::fake('reports');
        $owner = Patient::factory()->create();
        $report = MedicalReport::factory()->for($owner)->create();
        Storage::disk('reports')->put($report->file_path, 'private report');

        Sanctum::actingAs(Admin::factory()->create());

        $this->get("/api/medical-reports/{$report->id}/file")->assertOk();
    }

    public function test_guest_cannot_read_a_report_file(): void
    {
        $report = MedicalReport::factory()->create();

        $this->getJson("/api/medical-reports/{$report->id}/file")->assertUnauthorized();
    }

    public function test_legacy_public_report_is_moved_to_private_storage(): void
    {
        Storage::fake('public');
        Storage::fake('reports');
        $report = MedicalReport::factory()->create(['file_path' => 'reports/legacy.pdf']);
        Storage::disk('public')->put($report->file_path, 'legacy report');

        $this->assertSame(0, Artisan::call('medical-reports:secure-storage'));

        $this->assertTrue(Storage::disk('reports')->exists($report->file_path));
        $this->assertFalse(Storage::disk('public')->exists($report->file_path));
    }
}
