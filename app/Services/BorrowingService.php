<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Enums\LedgerEntryType;
use App\Enums\ReservationStatus;
use App\Exceptions\ConflictException;
use App\Models\Borrowing;
use App\Models\Copy;
use App\Models\Membership;
use App\Models\Reservation;
use App\Models\User;
use App\Support\Eligibility;
use Illuminate\Support\Facades\DB;

class BorrowingService
{
    public function __construct(
        private readonly EligibilityService $eligibility,
        private readonly InventoryService $inventory,
    ) {}

    /** استعارة مباشرة من المكتبة: النسخة لازم تكون متاحة */
    public function checkoutDirect(User $member, Copy $copy, User $staff): Borrowing
    {
        return DB::transaction(function () use ($member, $copy, $staff) {
            User::whereKey($member->id)->lockForUpdate()->firstOrFail();

            $eligibility = $this->assertCanBorrow($member);

            $locked = Copy::whereKey($copy->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== CopyStatus::Available) {
                throw new ConflictException('This copy is not available.', 'copy_not_available');
            }

            return $this->open($member, $locked, $staff, $eligibility->membership, null);
        });
    }

    /** استلام حجز أونلاين: النسخة محجوزة للعضو */
    public function checkoutReservation(Reservation $reservation, User $staff): Borrowing
    {
        return DB::transaction(function () use ($reservation, $staff) {
            $memberId = Reservation::whereKey($reservation->id)->value('user_id');
            $member = User::whereKey($memberId)->lockForUpdate()->firstOrFail();
            $res = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($res->status !== ReservationStatus::Active) {
                throw new ConflictException('Only an active reservation can be collected.', 'reservation_not_active');
            }
            if ($res->expires_at->lte(now())) {
                throw new ConflictException('This reservation has expired.', 'reservation_expired');
            }

            $eligibility = $this->assertCanBorrow($member);

            $copy = Copy::whereKey($res->copy_id)->lockForUpdate()->firstOrFail();

            if ($copy->status !== CopyStatus::Reserved) {
                throw new ConflictException('The reserved copy is not in a reserved state.', 'copy_invalid_status');
            }

            $borrowing = $this->open($member, $copy, $staff, $eligibility->membership, $res);

            // ASSUMPTION: الحجز المستلَم بيتقفل زي الملغي والمنتهي
            $res->forceFill([
                'status'       => ReservationStatus::Collected,
                'collected_at' => now(),
                'closed_at'    => now(),
                'closed_by'    => $staff->id,
            ])->save();

            return $borrowing;
        });
    }

    private function assertCanBorrow(User $member): Eligibility
    {
        $eligibility = $this->eligibility->assertAllowed($member);

        $out = Borrowing::open()->whereNull('lost_at')->where('user_id', $member->id)->count();

        if ($out >= $eligibility->membership->borrowing_limit) {
            throw new ConflictException('The borrowing limit has been reached.', 'borrowing_limit_reached');
        }

        return $eligibility;
    }

    private function open(User $member, Copy $copy, User $staff, Membership $membership, ?Reservation $reservation): Borrowing
    {
        $now = now();
        $due = $now->copy()->addDays($membership->borrow_days);

        $borrowing = Borrowing::create([
            'user_id'        => $member->id,
            'copies_id'      => $copy->id,
            'reservation_id' => $reservation?->id,
            'checked_out_by' => $staff->id,
            'borrowed_at'    => $now,
            'due_at'         => $due,
'lost_after_at'  => $due->copy()->addDays($membership->lostAfterDays()),        ]);

        $this->inventory->move($copy, CopyStatus::Borrowed, LedgerEntryType::Borrowed, $staff, 'Checked out', $borrowing);

        return $borrowing;
    }
}
