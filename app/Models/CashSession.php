<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSession extends Model
{
    const UPDATED_AT = null;
    const CREATED_AT = 'opened_at';

    protected $fillable = ['user_id', 'opening_minor'];

    protected function casts(): array
    {
        return [
            'opened_at'        => 'datetime',
            'closed_at'        => 'datetime',
            'opening_minor'    => 'integer',
            'counted_minor'    => 'integer',
            'expected_minor'   => 'integer',
            'difference_minor' => 'integer',
            'flagged'          => 'boolean',
        ];
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('closed_at');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(CashSessionAdjustment::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(MoneyLedgerEntry::class);
    }
}
