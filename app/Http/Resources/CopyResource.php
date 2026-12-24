<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CopyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'title_id'    => $this->title_id,
            'barcode'     => $this->barcode,
            'status'      => $this->status->value,
            'acquisition' => $this->acquisition->value,
            'price_minor' => $this->price_minor,
            'location_id' => $this->location_id,
        ];
    }
}
