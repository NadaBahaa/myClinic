<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StaffNotificationResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'        => $this->uuid,
            'type'      => $this->type,
            'title'     => $this->title,
            'body'      => $this->body,
            'data'      => $this->data,
            'readAt'    => $this->read_at?->toIso8601String(),
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
