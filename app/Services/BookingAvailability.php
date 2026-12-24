<?php

namespace App\Services;

use App\Models\{Booking, Borrowing, Copy, Reservation};

class BookingAvailability
{
    // يقفل نسخ العنوان الصالحة للحجز
    public function lockCopies(int $titleId)
    {
      return Copy::where('title_id', $titleId)
    ->whereNotIn('status', ['lost', 'withdrawn', 'for_sale', 'held_for_order', 'sold', 'moved'])
    ->orderBy('id')
    ->lockForUpdate()
    ->get();
    }

    public function isFree(Copy $copy, string $from, string $to, ?int $ignoreBookingId = null): bool
    {
        // 1. حجز متقاطع
        $booked = Booking::where('copy_id', $copy->id)
            ->blocking()
            ->overlapping($from, $to)
            ->when($ignoreBookingId, fn ($q) => $q->whereKeyNot($ignoreBookingId))
            ->lockForUpdate()
            ->exists();

        // 2. إعارة لسه ما رجعتش
       $borrowed = Borrowing::where('copies_id', $copy->id)
    ->whereNull('returned_at')
    ->where(fn ($q) => $q->whereDate('due_at', '>=', $from)
        ->orWhereDate('due_at', '<', today()))
    ->lockForUpdate()
    ->exists();

        // 3. حجز عادي شغال
        $reserved = Reservation::where('copy_id', $copy->id)
            ->where('status', 'active')
            ->whereDate('expires_at', '>=', $from)
            ->lockForUpdate()
            ->exists();

        return ! $booked && ! $borrowed && ! $reserved;
    }
}