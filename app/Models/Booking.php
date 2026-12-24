<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'user_id', 'title_id', 'copy_id', 'invoice_id', 'start_date', 'end_date',
        'status', 'total_fee_minor', 'deposit_minor', 'deposit_due_at', 'free_cancel_until',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'free_cancel_until' => 'date',
        'deposit_due_at' => 'datetime',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function title() { return $this->belongsTo(Title::class); }
    public function copy() { return $this->belongsTo(Copy::class); }

    // الحجوزات اللي ماسكة تواريخ
    public function scopeBlocking($q)
    {
        return $q->where(fn ($q) => $q->where('status', 'confirmed')
            ->orWhere(fn ($q) => $q->where('status', 'pending_payment')
                ->where('deposit_due_at', '>', now())));
    }

    // الحجوزات المتقاطعة مع فترة
    public function scopeOverlapping($q, string $from, string $to)
    {
        return $q->whereDate('start_date', '<=', $to)
            ->whereDate('end_date', '>=', $from);
    }
}
