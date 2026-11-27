<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\MedicalReport;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MedicalReportFileController extends Controller
{
    public function __invoke(Request $request, MedicalReport $medicalReport): StreamedResponse
    {
        $user = $request->user();

        if ($user instanceof Patient) {
            $user->medicalReports()->findOrFail($medicalReport->id);
        } elseif (! ($user instanceof Admin)) {
            abort(403);
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('reports');
        abort_unless($disk->exists($medicalReport->file_path), 404, 'ملف التقرير غير موجود.');

        return $disk->response(
            $medicalReport->file_path,
            $medicalReport->file_name,
            [
                'Content-Type' => $disk->mimeType($medicalReport->file_path) ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
    }
}
