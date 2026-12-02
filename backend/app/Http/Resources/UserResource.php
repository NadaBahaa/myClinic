<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'                 => $this->uuid,
            'name'               => $this->name,
            'email'              => $this->email,
            'role'               => $this->role,
            'isActive'           => (bool) $this->is_active,
            'practitionerTypeId' => $this->practitionerType?->uuid ?? $this->doctor?->practitionerType?->uuid,
            'doctorId'           => $this->when($this->relationLoaded('doctor') && $this->doctor, fn () => $this->doctor->uuid),
            'locale'             => in_array($this->locale, ['en', 'ar'], true) ? $this->locale : 'en',
            'permissions'        => $this->permissions, // uses model accessor
        ];
    }
}
