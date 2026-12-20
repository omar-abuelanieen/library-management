<?php
namespace App\Models;

use App\Enums\PaymentOutcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    const UPDATED_AT = null;

   protected $fillable = [
    'payment_id', 'amount_minor', 'outcome', 'reason',
    'gateway_reference', 'cash_session_id', 'user_id', 'idempotency_key',
];

    protected function casts(): array
    {
        return [
            'outcome'      => PaymentOutcome::class,
            'amount_minor' => 'integer',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }
}
