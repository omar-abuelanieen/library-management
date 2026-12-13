<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LedgerEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'type'              => $this->type->value,
            'copy_id'           => $this->copy_id,
            'title_id'          => $this->title_id,
            'status_before'     => $this->status_before?->value,
            'status_after'      => $this->status_after->value,
            'available_delta'   => $this->available_delta,
            'available_after'   => $this->available_after,
            'reason'            => $this->reason,
            'user'              => $this->whenLoaded('user', fn () => [
                'id'   => $this->user->id,
                'name' => $this->user->name,
            ]),
            'source'            => $this->source_type
                ? ['type' => class_basename($this->source_type), 'id' => $this->source_id]
                : null,
            'reverses_entry_id' => $this->reverses_entry_id,
            'reversed_by'       => $this->whenLoaded('reversedBy', fn () => $this->reversedBy?->id),
            'created_at'        => $this->created_at?->toIso8601String(),
        ];
    }
}
