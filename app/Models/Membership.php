<?php
namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Membership extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'membership_plan_id', 'invoice_id', 'plan_name', 'fee_minor',
        'duration_days', 'borrowing_limit', 'reservation_limit', 'borrow_days',
        'starts_at', 'expires_at','lost_after_days'
    ];

    protected function casts(): array
    {
        return [
            'starts_at'            => 'datetime',
            'expires_at'           => 'datetime',
            'expiring_notified_at' => 'datetime',
            'expired_notified_at'  => 'datetime',
            'fee_minor'            => 'integer',
        ];
    }

    public function scopeActive(Builder $query, ?CarbonInterface $at = null): Builder
    {
        $at ??= now();

        return $query->where('starts_at', '<=', $at)->where('expires_at', '>', $at);
    }

    public function scopeExpired(Builder $query, ?CarbonInterface $at = null): Builder
    {
        return $query->where('expires_at', '<=', $at ?? now());
    }

    public function isActive(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return $this->starts_at <= $at && $this->expires_at > $at;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id')->withTrashed();
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
    public function lostAfterDays(): int
{
    return $this->lost_after_days ?? $this->plan->lost_after_days;
}
}
