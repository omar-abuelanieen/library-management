<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'copy_id' => $this->copies_id,
            'barcode' => $this->whenLoaded('copy', fn () => $this->copy->barcode),
            'status' => $this->status->value,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'collected_at' => $this->collected_at?->toIso8601String(),
        ];
    }
}