<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class TwoFactorSettingsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'enabled' => $this->two_factor_enabled,
            'channel' => $this->two_factor_channel?->value,
            'phone' => $this->phone ? Str::mask($this->phone, '*', 3, -3) : null,
            'phone_verified' => $this->phone_verified_at !== null,
        ];
    }
}
