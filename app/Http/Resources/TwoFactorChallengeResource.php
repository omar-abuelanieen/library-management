<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TwoFactorChallengeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'challenge_id' => $this->id,
            'channel' => $this->channel->value,
            'expires_at' => $this->expires_at->toIso8601String(),
        ];
    }
}
