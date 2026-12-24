<?php
// app/Services/ReservationService.php
namespace App\Services;

use App\Enums\CopyStatus;
use App\Enums\LedgerEntryType;
use App\Enums\ReservationStatus;
use App\Events\ReservationPlaced;
use App\Exceptions\ConflictException;
use App\Models\Copy;
use App\Models\Reservation;
use App\Models\Title;
use App\Models\User;
use App\Settings\CirculationSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReservationService
{
    public function __construct(
        private InventoryService $inventory,
        private EligibilityService $eligibility,
        private CirculationSettings $settings,
    ) {}

    public function reserve(User $member, Title $title, User $actor): Reservation
    {
        $reservation = DB::transaction(function () use ($member, $title, $actor) {
            // قفل العضو عشان طلبين في نفس اللحظة ميعدوش الحد
            User::whereKey($member->id)->lockForUpdate()->firstOrFail();

            $eligibility = $this->eligibility->assertAllowed($member);

            $active = Reservation::active()->where('user_id', $member->id)->count();

            if ($active >= $eligibility->membership->reservation_limit) {
                throw new ConflictException('The reservation limit has been reached.', 'reservation_limit_reached');
            }

            // أول نسخة متاحة من الكتاب، مع قفلها
            $copy = Copy::where('title_id', $title->id)
                ->where('status', CopyStatus::Available->value)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $copy) {
                throw new ConflictException('No copy of this title is available.', 'no_copy_available');
            }

            $reservation = Reservation::create([
                'user_id' => $member->id,
                'copy_id' => $copy->id,
                'status' => ReservationStatus::Active,
                'expires_at' => now()->addHours($this->settings->reservation_pickup_hours),
            ]);

            $this->moveCopy($copy, CopyStatus::Reserved, LedgerEntryType::Reserved, $actor, 'Reserved online', $reservation);

            return $reservation;
        });

        // بعد الـ commit: الـ listener ميشتغلش على حجز اتعمله rollback
        event(new ReservationPlaced($reservation->id));

        return $reservation->load('copy.title.translations');
    }

    public function cancel(Reservation $reservation, User $actor): Reservation
    {
        return DB::transaction(function () use ($reservation, $actor) {
            $locked = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReservationStatus::Active) {
                throw new ConflictException('Only an active reservation can be cancelled.', 'reservation_not_active');
            }

            $reason = $actor->id === $locked->user_id ? 'Reservation cancelled by the member' : 'Reservation cancelled by staff';

            $this->release($locked, ReservationStatus::Cancelled, $actor, $actor, $reason);

            return $locked->load('copy.title.translations');
        });
    }

    // بتنهي الحجوزات اللي ميعادها فات، والـ scheduler بينده عليها
    public function expireDue(?CarbonInterface $at = null, int $batch = 100): int
    {
        $at ??= now();
        $expired = 0;

        do {
            $ids = Reservation::active()
                ->where('expires_at', '<=', $at)
                ->orderBy('id')
                ->limit($batch)
                ->pluck('id');

            $progress = 0;

            foreach ($ids as $id) {
                // حجز بيفشل ما بيوقفش الباقي
                try {
                    if ($this->expireOne($id, $at)) {
                        $expired++;
                        $progress++;
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            }
        } while ($ids->count() === $batch && $progress > 0);

        return $expired;
    }

    private function expireOne(int $id, CarbonInterface $at): bool
    {
        return DB::transaction(function () use ($id, $at) {
            $reservation = Reservation::whereKey($id)->lockForUpdate()->first();

            if (! $reservation
                || $reservation->status !== ReservationStatus::Active
                || $reservation->expires_at > $at) {
                return false;
            }

            // مفيش موظف هنا، فالـ ledger بيتسجل باسم صاحب الحجز
            $member = User::withTrashed()->findOrFail($reservation->user_id);

            $this->release(
                $reservation,
                ReservationStatus::Expired,
                null,
                $member,
                'Reservation expired: not collected by the deadline',
            );

            return true;
        });
    }

    // الحجز بيتقفل والنسخة بترجع متاحة
    private function release(Reservation $locked, ReservationStatus $as, ?User $closedBy, User $ledgerActor, string $reason): void
    {
        $locked->forceFill([
            'status' => $as,
            'closed_at' => now(),
            'closed_by' => $closedBy?->id,
        ])->save();

        $copy = Copy::whereKey($locked->copy_id)->lockForUpdate()->firstOrFail();

        $this->moveCopy($copy, CopyStatus::Available, LedgerEntryType::ReservationReleased, $ledgerActor, $reason, $locked);
    }

    // المكان الوحيد اللي بينده على خدمة المخزون
    private function moveCopy(Copy $copy, CopyStatus $to, LedgerEntryType $type, User $actor, string $reason, Reservation $source): void
    {
        $this->inventory->move($copy, $to, $type, $actor, $reason, $source);
    }
}