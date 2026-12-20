<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BorrowingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'copy_id' => $this->copies_id,
            'barcode' => $this->whenLoaded('copy', fn () => $this->copy->barcode),
            'borrowed_at' => $this->borrowed_at?->toIso8601String(),
            'due_at' => $this->due_at?->toIso8601String(),
            'returned_at' => $this->returned_at?->toIso8601String(),
            'lost_at' => $this->lost_at?->toIso8601String(),
            'is_overdue' => ! $this->returned_at && ! $this->lost_at && $this->due_at->isPast(),
            'fines' => FineResource::collection($this->whenLoaded('fines')),
        ];
    }
}
