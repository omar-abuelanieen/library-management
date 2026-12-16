<?php
namespace App\Models;

use App\Enums\PaymentOutcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAttempt extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'payment_id', 'outcome', 'gateway_reference', 'failure_reason',
        'cash_session_id', 'user_id',
    ];

    protected function casts(): array
    {
        return ['outcome' => PaymentOutcome::class];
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
