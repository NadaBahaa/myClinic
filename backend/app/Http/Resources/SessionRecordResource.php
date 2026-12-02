<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SessionRecordResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'                  => $this->uuid,
            'patientFileId'       => $this->whenLoaded('patientFile', fn() => $this->patientFile->uuid),
            'patientId'           => $this->whenLoaded('patientFile', fn() => $this->patientFile->patient?->uuid),
            'patientName'         => $this->whenLoaded('patientFile', fn() => $this->patientFile->patient?->name),
            'doctorId'            => $this->whenLoaded('patientFile', fn() => $this->patientFile->doctor?->uuid),
            'doctorName'          => $this->whenLoaded('patientFile', fn() => $this->patientFile->doctor?->name),
            'appointmentId'       => $this->appointment?->uuid,
            'appointmentDate'     => $this->appointment?->date?->toDateString(),
            'appointmentTime'     => $this->appointment?->start_time,
            'date'                => $this->date->toDateString(),
            'serviceId'           => $this->service?->uuid,
            'serviceName'         => $this->service_name,
            'servicePrice'        => $this->service_price,
            'discountAmount'      => (float) $this->discount_amount,
            'originalServicePrice'=> $this->original_service_price !== null ? (float) $this->original_service_price : null,
            'couponCode'          => $this->whenLoaded('coupon', fn() => $this->coupon?->code),
            'materialsUsed'       => $this->whenLoaded('materialUsages', function () {
                return $this->materialUsages->map(fn($u) => [
                    'materialId'   => $u->material->uuid ?? null,
                    'materialName' => $u->material_name,
                    'quantity'     => $u->quantity,
                    'unitPrice'    => $u->unit_price,
                    'totalPrice'   => $u->total_price,
                ]);
            }),
            'totalMaterialsCost'  => $this->total_materials_cost,
            'netProfit'           => $this->net_profit,
            'performedBy'         => $this->performed_by,
            'notes'               => $this->notes,
            'paymentMethod'       => $this->payment_method,
            'paymentAmount'       => $this->payment_amount !== null ? (float) $this->payment_amount : null,
            'paymentConfirmedAt'  => $this->payment_confirmed_at?->toIso8601String(),
            'clinicalConfirmedAt' => $this->clinical_confirmed_at?->toIso8601String(),
            'clinicalNotes'       => $this->clinical_notes,
            'needsClinicalConfirm'=> $this->payment_confirmed_at !== null && $this->clinical_confirmed_at === null,
        ];
    }
}
