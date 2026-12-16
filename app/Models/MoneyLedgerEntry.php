<?php
namespace App\Models;

use App\Enums\MoneyEntryType;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MoneyLedgerEntry extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'type', 'method', 'amount_minor', 'invoice_id', 'payment_id',
        'payment_attempt_id', 'refund_id', 'cash_session_id', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'type'         => MoneyEntryType::class,
            'method'       => PaymentMethod::class,
            'amount_minor' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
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
