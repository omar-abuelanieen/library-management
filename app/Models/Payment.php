<?php
namespace App\Models;

use App\Enums\PaymentGatewayName;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    const UPDATED_AT = null;

protected $fillable = ['invoice_id', 'method', 'gateway', 'amount_minor', 'user_id', 'idempotency_key'];
    protected function casts(): array
    {
        return [
            'method'       => PaymentMethod::class,
            'gateway'      => PaymentGatewayName::class,
            'amount_minor' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }
    public function intents(): HasMany
{
    return $this->hasMany(PaymentIntent::class);
}
}
