<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'status'       => $this->status->value,
            'supplier'     => new SupplierResource($this->whenLoaded('supplier')),
            'lines'        => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($line) => [
                'id'       => $line->id,
                'title_id' => $line->title_id,
                'title'    => $line->title?->getTranslation(null, true)?->name,
                'quantity' => $line->quantity,
            ])->values()),
            'created_by'   => $this->created_by,
            'ordered_by'    => $this->ordered_by,
            'ordered_at'    => $this->ordered_at?->toIso8601String(),
            'cancelled_by' => $this->cancelled_by,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'received_by'  => $this->received_by,
            'received_at'  => $this->received_at?->toIso8601String(),
            'created_at'   => $this->created_at?->toIso8601String(),
        ];
    }
}
