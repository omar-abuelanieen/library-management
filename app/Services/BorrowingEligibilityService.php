<?php

namespace App\Services;

use App\Enums\BlockReason;
use App\Models\User;

class BorrowingEligibilityService
{
    /** @return BlockReason[] */
    public function forBorrowing(User $user): array
    {
        $reasons = $this->generalReasons($user);
        $membership = $user->activeMembership();

        if ($membership) {
            $out = $user->borrowings()->open()->whereNull('lost_at')->count();

            if ($out >= $membership->borrowing_limit) {
                $reasons[] = BlockReason::BorrowingLimitReached;
            }
        }

        return $reasons;
    }

    /** @return BlockReason[] */
    public function forReservation(User $user): array
    {
        $reasons = $this->generalReasons($user);
        $membership = $user->activeMembership();

        if ($membership) {
            $held = $user->reservations()->active()->where('expires_at', '>', now())->count();

            if ($held >= $membership->reservation_limit) {
                $reasons[] = BlockReason::ReservationLimitReached;
            }
        }

        return $reasons;
    }

    /** @return BlockReason[] */
    private function generalReasons(User $user): array
    {
        $reasons = [];

        if (! $user->activeMembership()) {
            $reasons[] = BlockReason::NoActiveMembership;
        }

        if ($user->borrowings()->overdue()->whereNull('lost_at')->exists()) {
            $reasons[] = BlockReason::OverdueBorrowing;
        }

        return $reasons;
    }
}