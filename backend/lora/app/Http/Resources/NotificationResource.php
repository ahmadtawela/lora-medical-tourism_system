<?php

namespace App\Http\Resources;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Notification */
class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $patient = $this->relationLoaded('patient') ? $this->patient : null;
        $type = $this->type;

        return [
            'id' => $this->id,
            'type' => $type?->value,
            'type_label' => $type?->label() ?? 'تنبيه',
            'severity' => $type?->severity() ?? 'info',
            'title' => $this->title,
            'patient' => $patient ? [
                'id' => $patient->id,
                'name' => $patient->name,
            ] : null,
            'related_invoice_id' => $this->related_invoice_id,
            'related_report_id' => $this->related_report_id,
            'event_date' => $this->event_date?->toDateString(),
            'is_read' => (bool) $this->is_read,
            'created_at' => $this->created_at?->toDateString(),
            'can_delete' => $this->canBeDeleted(),
        ];
    }
}
