<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PatientImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_and_import_a_real_xlsx_file(): void
    {
        Notification::fake();
        Sanctum::actingAs(Admin::factory()->create());

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['الاسم الكامل', 'البريد الإلكتروني', 'رقم الواتساب', 'الدولة', 'نوع العملية'],
            ['مريض تجريبي', 'xlsx-patient@example.com', '+966501234567', 'SA', 'زراعة الشعر'],
        ], null, 'A1');

        $path = tempnam(sys_get_temp_dir(), 'patient-import-');
        (new Xlsx($spreadsheet))->save($path);
        $file = new UploadedFile(
            $path,
            'patients.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );

        try {
            $response = $this->postJson('/api/admin/patients/import', ['file' => $file]);
        } finally {
            unlink($path);
        }

        $response->assertOk()
            ->assertJsonPath('imported', 1)
            ->assertJsonPath('failed', 0);

        $this->assertDatabaseHas('patients', [
            'email' => 'xlsx-patient@example.com',
            'name' => 'مريض تجريبي',
        ]);
        $this->assertSame(1, Patient::count());
    }
}
