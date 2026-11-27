<?php

namespace App\Http\Controllers\Api\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePatientMedicalReportRequest;
use App\Http\Resources\MedicalReportResource;
use App\Models\MedicalReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * يطابق صفحة "تقاريري" في بوابة المريض: عرض التقارير الخاصة به فقط،
 * ورفع تقرير جديد عبر نموذج "رفع تقرير طبي" (بدون حقل patient_id - يُشتق من المستخدم المسجّل).
 */
class MedicalReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $reports = $request->user()->medicalReports()->with('patient')->latest()->paginate(min($request->integer('per_page', 20), 100));

        return response()->json([
            'data' => MedicalReportResource::collection($reports->items()),
            'meta' => [
                'current_page' => $reports->currentPage(),
                'last_page' => $reports->lastPage(),
                'total' => $reports->total(),
            ],
        ]);
    }

    public function store(StorePatientMedicalReportRequest $request): JsonResponse
    {
        $file = $request->file('file');
        try {
            $path = $file->store('', 'reports');
            if (! is_string($path)) {
                return response()->json(['message' => 'تعذر حفظ ملف التقرير. حاول مرة أخرى.'], 500);
            }

            $report = $request->user()->medicalReports()->create([
                'diagnosis_name' => $request->diagnosis_name,
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'file_type' => MedicalReport::detectFileType($file->getClientOriginalName()),
                'description' => $request->description,
                'uploaded_by_type' => 'patient',
                'uploaded_by_id' => $request->user()->id,
            ]);
        } catch (Throwable $exception) {
            if (isset($path) && is_string($path)) {
                Storage::disk('reports')->delete($path);
            }
            report($exception);

            return response()->json(['message' => 'تعذر رفع ملف التقرير وحفظه. تحقق من حجم الملف وصلاحيات التخزين وحاول مرة أخرى.'], 500);
        }

        return response()->json(new MedicalReportResource($report->load('patient')), 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $report = $request->user()->medicalReports()
            ->where('uploaded_by_type', 'patient')
            ->where('uploaded_by_id', $request->user()->id)
            ->findOrFail($id);

        $report->delete();

        return response()->json(['message' => 'تم حذف التقرير الذي رفعته بنجاح.']);
    }
}
