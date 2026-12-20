<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
public function toArray(Request $request): array
{
    return [
        'id'           => $this->id,
        'invoice_id'   => $this->invoice_id,
        'method'       => $this->method->value,
        'amount_minor' => $this->amount_minor,
        'created_at'   => $this->created_at,
        'status'       => $this->resolveStatus(),
        'checkout_url' => $this->whenLoaded('intents', fn () => $this->pendingCheckoutUrl()),
        'attempts'     => $this->whenLoaded('attempts', fn () => $this->attempts->map(fn ($a) => [
            'id' => $a->id, 'outcome' => $a->outcome->value,
            'failure_reason' => $a->failure_reason, 'created_at' => $a->created_at,
        ])),
        'intents'      => $this->whenLoaded('intents', fn () => $this->intents->map(fn ($i) => [
            'id' => $i->id, 'status' => $i->status, 'expires_at' => $i->expires_at,
            'resolved_at' => $i->resolved_at,
        ])),
    ];
}

private function resolveStatus(): string
{
    if ($this->relationLoaded('attempts')
        && $this->attempts->contains(fn ($a) => $a->outcome->value === 'succeeded')) {
        return 'succeeded';
    }
    if ($this->relationLoaded('intents')) {
        if ($this->intents->contains(fn ($i) => $i->status === 'pending' && $i->expires_at->isFuture())) {
            return 'pending';
        }
        if ($this->intents->contains(fn ($i) => $i->status === 'unapplied')) {
            return 'unapplied';
        }
    }

    return 'failed';
}

private function pendingCheckoutUrl(): ?string
{
    return $this->intents
        ->first(fn ($i) => $i->status === 'pending' && $i->expires_at->isFuture())?->checkout_url;
}
}
