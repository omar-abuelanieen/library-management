<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Enums\LedgerEntryType;
use App\Models\Borrowing;
use App\Models\Copy;
use App\Models\Fine;
use App\Models\User;
use App\Settings\CirculationSettings;
use App\Exceptions\ConflictException;
use App\Enums\InvoiceLineType;
use App\Enums\InvoiceStatus;
use App\Models\FineReversal;
use App\Models\InvoiceLine;
use Illuminate\Support\Facades\DB;

final class FineService
{
    public const SOURCE = 'borrowing';
    public const LATE = 'late';
    public const LOST = 'lost';
    public const DAMAGED = 'damaged';
   public function __construct(
    private readonly FineCalculator $calc,
    private readonly CirculationSettings $settings,
    private readonly InventoryService $inventory,
    private readonly InvoiceService $invoices,
    private readonly InvoiceLifecycleService $lifecycle,
private readonly InvoiceBalance $balances,
) {}

public function returnBook(Borrowing $borrowing, User $by, ?int $damageAmount = null, ?string $damageReason = null, array $photos = []): Borrowing
{
    return DB::transaction(function () use ($borrowing, $by, $damageAmount, $damageReason, $photos) {
        $b = $this->lock($borrowing);
        $now = now();

        if ($b->returned_at !== null) {
            throw new ConflictException('This borrowing was already returned.', 'borrowing_already_returned');
        }
        if ($b->lost_at !== null) {
            throw new ConflictException('This borrowing is marked lost. Use the found flow.', 'borrowing_marked_lost');
        }

        $days = $this->calc->lateDays($b->due_at, $now, $this->settings->late_grace_days);

        if ($days > 0) {
            $amount = $this->calc->lateAmount($days, $this->settings->late_fine_daily_rate_minor, $this->lostAmount($b));
            $this->createFine($b, self::LATE, $amount, "Returned {$days} day(s) late.", $by);
        }

        if ($damageAmount !== null) {
            $this->createFine($b, self::DAMAGED, $damageAmount, $damageReason, $by);
        }

        $this->moveCopy($b, CopyStatus::Available, LedgerEntryType::Returned, $by, 'Returned.');

        $b->returned_at = $now;
        $b->returned_to = $by->id;
        $b->save();

        foreach ($photos as $photo) {
            $b->addMedia($photo)->toMediaCollection('damage_photos');
        }

        return $b;
    });
}

    public function reportLost(Borrowing $borrowing, User $by): Borrowing
    {
        return DB::transaction(function () use ($borrowing, $by) {
            $b = $this->lock($borrowing);

            if ($b->returned_at !== null || $b->lost_at !== null) {
throw new ConflictException('This borrowing is not open.', 'borrowing_not_open');            }

            $this->createFine($b, self::LOST, $this->lostAmount($b), 'Reported lost.', $by);
            $b->lost_at = now();
            $b->save();
            $this->moveCopy($b, CopyStatus::Lost, LedgerEntryType::Lost, $by, 'Reported lost.');

            return $b;
        });
    }

    public function autoMarkLost(): int
    {
        $system = User::system();

        $ids = Borrowing::query()
            ->whereNull('returned_at')->whereNull('lost_at')
            ->where('lost_after_at', '<=', now())
            ->pluck('id');

        $count = 0;
        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $system, &$count) {
                $b = Borrowing::whereKey($id)->lockForUpdate()->first();
                if (! $b || $b->returned_at !== null || $b->lost_at !== null) {
                    return;
                }
                $this->createFine($b, self::LOST, $this->lostAmount($b), 'Not returned within the allowed period.', $system);
                $b->lost_at = now();
                $b->save();
                $this->moveCopy($b, CopyStatus::Lost, LedgerEntryType::Lost, $system, 'Not returned within the allowed period.');
                $count++;
            });
        }

        return $count;
    }

    private function lock(Borrowing $borrowing): Borrowing
    {
        return Borrowing::query()->whereKey($borrowing->id)->lockForUpdate()->firstOrFail();
    }

    private function lostAmount(Borrowing $b): int
    {
        $price = Copy::whereKey($b->copies_id)->value('price_minor');

        return $this->calc->lostAmount(
            $price !== null ? (int) $price : null,
            $this->settings->lost_fine_amount_minor,
        );
    }

   private function createFine(Borrowing $b, string $type, int $amount, string $reason, User $by): Fine
{
    $fine = Fine::firstOrCreate(
        ['source_type' => $b->getMorphClass(), 'source_id' => $b->id, 'type' => $type],
        ['user_id' => $b->user_id, 'amount_minor' => $amount, 'reason' => $reason, 'created_by' => $by->id],
    );

    if ($fine->wasRecentlyCreated && $amount > 0) {
        $this->invoices->issue($b->user, [[
            'type' => InvoiceLineType::Fine,
            'description' => $reason,
            'unit_amount_minor' => $amount,
            'fine_id' => $fine->id,
        ]], $by);
    }

    return $fine;
}

    private function moveCopy(Borrowing $b, CopyStatus $to, LedgerEntryType $type, User $by, string $reason): void
    {
        $copy = Copy::findOrFail($b->copies_id);

        if ($copy->status === $to) {
            return;
        }

        $this->inventory->move($copy, $to, $type, $by, $reason, $b);
    }
    public function found(Borrowing $borrowing, User $by): Borrowing
{
    return DB::transaction(function () use ($borrowing, $by) {
        $b = $this->lock($borrowing);

        if ($b->returned_at !== null || $b->lost_at === null) {
            throw new ConflictException('This borrowing is not marked lost.', 'borrowing_not_lost');
        }

        $copy = Copy::whereKey($b->copies_id)->lockForUpdate()->firstOrFail();

        if (! in_array($copy->status, [CopyStatus::Lost, CopyStatus::Available], true)) {
            throw new ConflictException('The copy cannot be marked found.', 'copy_invalid_status');
        }

        $lostFine = $b->fines()->where('type', self::LOST)->first();

        if ($lostFine) {
            FineReversal::firstOrCreate(
                ['fine_id' => $lostFine->id],
                ['reason' => 'Book found.', 'created_by' => $by->id],
            );

            $invoice = InvoiceLine::where('fine_id', $lostFine->id)->first()?->invoice;

            if ($invoice) {
                $state = $this->balances->for($invoice);

                if ($state['paid'] === 0 && ! in_array($state['status'], [InvoiceStatus::Cancelled, InvoiceStatus::Void], true)) {
                    $this->lifecycle->cancel($invoice, 'Book found.', $by);
                }
            }
        }

        $days = $this->calc->lateDays($b->due_at, now(), $this->settings->late_grace_days);

        if ($days > 0) {
            $amount = $this->calc->lateAmount($days, $this->settings->late_fine_daily_rate_minor, $this->lostAmount($b));
            $this->createFine($b, self::LATE, $amount, "Found {$days} day(s) late.", $by);
        }

        $this->moveCopy($b, CopyStatus::Available, LedgerEntryType::Found, $by, 'Found.');

        $b->returned_at = now();
        $b->returned_to = $by->id;
        $b->save();

        return $b;
    });
}
}
