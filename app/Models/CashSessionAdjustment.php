<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashSessionAdjustment extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['cash_session_id', 'amount_minor', 'reason', 'user_id'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer'];
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
