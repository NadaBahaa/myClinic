<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MaterialOrToolResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'                  => $this->uuid,
            'name'                => $this->name,
            'type'                => $this->type,
            'unitPrice'           => $this->unit_price,
            'unit'                => $this->unit,
            'stockQuantity'       => $this->stock_quantity,
            'supplier'            => $this->supplier,
            'notes'               => $this->notes,
            'practitionerTypeIds' => $this->whenLoaded('practitionerTypes', fn () => $this->practitionerTypes->pluck('uuid')->values()),
            'practitionerTypes'   => $this->whenLoaded('practitionerTypes', fn () => $this->practitionerTypes->map(fn ($t) => [
                'id'   => $t->uuid,
                'name' => $t->name,
            ])->values()),
            'serviceIds'          => $this->whenLoaded('services', fn () => $this->services->pluck('uuid')->values()),
            'services'            => $this->whenLoaded('services', fn () => $this->services->map(fn ($s) => [
                'id'   => $s->uuid,
                'name' => $s->name,
            ])->values()),
        ];
    }
}
