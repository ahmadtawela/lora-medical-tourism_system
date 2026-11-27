<?php

namespace App\Http\Resources;

use App\Models\MedicalReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MedicalReport */
class MedicalReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $patient = $this->patient;

        return [
            'id' => $this->id,
            'diagnosis_name' => $this->diagnosis_name,
            'patient' => $patient ? [
                'id' => $patient->id,
                'name' => $patient->name,
            ] : null,
            'file_name' => $this->file_name,
            'file_type' => $this->file_type,
            'file_url' => route('medical-reports.file', ['medicalReport' => $this->id], false),
            'description' => $this->description,
            'extracted_text' => $this->extracted_text,
            'uploaded_by_type' => $this->uploaded_by_type,
            'uploaded_by_id' => $this->uploaded_by_id,
            'created_at' => $this->created_at?->toDateString(),
        ];
    }
}
