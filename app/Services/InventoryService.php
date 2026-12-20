<?php
namespace App\Services;

use App\Enums\CopyAcquisition;
use App\Enums\CopyStatus;
use App\Enums\LedgerEntryType;
use App\Models\Copy;
use App\Models\LedgerEntry;
use App\Models\Title;
use App\Models\User;
use App\Exceptions\ConflictException;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;

class InventoryService
{
    /**
     * بيعمل نسخة جديدة متاحة ويكتب لها سطر ledger.
     * لازم تتنادى جوه transaction.
     */
    public function addCopy(array $attributes, User $user, Model $source): Copy
    {
        $copy = new Copy($attributes);
        $copy->acquisition = $attributes['acquisition'] ?? CopyAcquisition::Purchased;
        $copy->status = CopyStatus::Available;
        $copy->save();

        // الباركود من الـ id: فريد ومقروء
        $copy->barcode = 'LIB-'.str_pad((string) $copy->id, 8, '0', STR_PAD_LEFT);
        $copy->save();

        $this->apply($copy, null, CopyStatus::Available, LedgerEntryType::Received, $user, $source);

        return $copy;
    }

    /**
     * الميثود الوحيدة اللي بتلمس عدد التايتل وبتكتب في الـ ledger.
     * بتتنادى من addCopy دلوقتي، ومن تغيير الحالات (lost, withdrawn...) في الخطوة 5.
     */
   private function apply(
    Copy $copy,
    ?CopyStatus $from,
    CopyStatus $to,
    LedgerEntryType $type,
    User $user,
    ?Model $source = null,
    ?string $reason = null,
    ?LedgerEntry $reverses = null,
): LedgerEntry {
    if (DB::transactionLevel() === 0) {
        throw new \LogicException('InventoryService::apply must run inside a database transaction.');
    }

    // 1) قفل التايتل
    $title = Title::withTrashed()->whereKey($copy->title_id)->lockForUpdate()->firstOrFail();

    // 2) الفرق في المتاح
    $delta = CopyStatus::availabilityChange($from, $to);

    if ($delta !== 0) {
        $title->increment('available_copies_count', $delta);
    }

    // 3) حالة النسخة نفسها
    $copy->status = $to;
    $copy->save();

    // 4) سطر الـ ledger
    return LedgerEntry::create([
        'type'              => $type,
        'copy_id'           => $copy->id,
        'title_id'          => $copy->title_id,
        'status_before'     => $from,
        'status_after'      => $to,
        'available_delta'   => $delta,
        'available_after'   => $title->available_copies_count,
        'user_id'           => $user->id,
        'reason'            => $reason,
        'source_type'       => $source?->getMorphClass(),
        'source_id'         => $source?->getKey(),
        'reverses_entry_id' => $reverses?->id,
    ]);
}
public function markLost(Copy $copy, User $user, string $reason): Copy
{
    return $this->change($copy, [CopyStatus::Available], CopyStatus::Lost, LedgerEntryType::Lost, $user, $reason);
}

public function markWithdrawn(Copy $copy, User $user, string $reason): Copy
{
    return $this->change($copy, [CopyStatus::Available], CopyStatus::Withdrawn, LedgerEntryType::Withdrawn, $user, $reason);
}

private function change(
    Copy $copy,
    array $allowedFrom,
    CopyStatus $to,
    LedgerEntryType $type,
    User $user,
    string $reason,
): Copy {
    return DB::transaction(function () use ($copy, $allowedFrom, $to, $type, $user, $reason) {
        $locked = $this->lockCopy($copy);

        if (! in_array($locked->status, $allowedFrom, true)) {
            throw new ConflictException(
                "A {$locked->status->value} copy cannot be changed to {$to->value}.",
                'copy_invalid_status',
            );
        }

        $this->apply($locked, $locked->status, $to, $type, $user, null, $reason);

        return $locked;
    });
}
public function move(
    Copy $copy,
    CopyStatus $to,
    LedgerEntryType $type,
    User $actor,
    ?string $reason = null,
    ?Model $source = null,
): Copy {
    return DB::transaction(function () use ($copy, $to, $type, $actor, $reason, $source) {
        $locked = $this->lockCopy($copy);

        if ($locked->status === $to) {
            throw new ConflictException(
                "The copy is already {$to->value}.",
                'copy_invalid_status',
            );
        }

        $this->apply($locked, $locked->status, $to, $type, $actor, $source, $reason);

        return $locked;
    });
}
public function markForSale(Copy $copy, User $user, string $reason, int $priceMinor): Copy
{
    return DB::transaction(function () use ($copy, $user, $reason, $priceMinor) {
        $locked = $this->lockCopy($copy);

        $eligible = $locked->status === CopyStatus::Withdrawn
            || ($locked->acquisition === CopyAcquisition::Donated
                && $locked->status === CopyStatus::Available);

        if (! $eligible) {
            throw new ConflictException(
                'Only a withdrawn or donated copy can be marked for sale.',
                'copy_not_sellable',
            );
        }

        $locked->price_minor = $priceMinor;

        $this->apply(
            $locked, $locked->status, CopyStatus::ForSale,
            LedgerEntryType::MarkedForSale, $user, null, $reason,
        );

        return $locked;
    });
}

public function relocate(Copy $copy, int $locationId, User $user, string $reason): Copy{
    return DB::transaction(function () use ($copy, $locationId, $user, $reason) {
        $locked = $this->lockCopy($copy);

        if (! in_array($locked->status, [CopyStatus::Available, CopyStatus::Withdrawn], true)) {
            throw new ConflictException(
                "A {$locked->status->value} copy cannot be moved.",
                'copy_invalid_status',
            );
        }

        $locked->location_id = $locationId;

        $this->apply(
            $locked, $locked->status, $locked->status,
            LedgerEntryType::Moved, $user, null, $reason,
        );

        return $locked;
    });
}
public function reverse(LedgerEntry $entry, User $user, string $reason): LedgerEntry
{
    return DB::transaction(function () use ($entry, $user, $reason) {
        // 1) قفل النسخة الأول (نفس ترتيب القفل في باقي العمليات: النسخة ثم التايتل)
        $locked = Copy::whereKey($entry->copy_id)->lockForUpdate()->firstOrFail();

        // 2) قراءة الحركة من الداتابيز بعد القفل
        $entry = LedgerEntry::findOrFail($entry->id);

        $reversible = [
            LedgerEntryType::Lost,
            LedgerEntryType::Withdrawn,
            LedgerEntryType::MarkedForSale,
        ];

        if (! in_array($entry->type, $reversible, true) || $entry->status_before === null) {
            throw new ConflictException('This ledger entry cannot be reversed.', 'ledger_entry_not_reversible');
        }

        // 3) اتعكست قبل كده؟
        if (LedgerEntry::where('reverses_entry_id', $entry->id)->exists()) {
            throw new ConflictException('This ledger entry was already reversed.', 'ledger_entry_already_reversed');
        }

        // 4) النسخة لسه في الحالة اللي الحركة وصلتلها؟
        if ($locked->status !== $entry->status_after) {
            throw new ConflictException(
                'The copy status changed after this entry, so it cannot be reversed.',
                'copy_status_changed',
            );
        }

        // 5) لو كانت للبيع، السعر يتشال
        if ($entry->type === LedgerEntryType::MarkedForSale) {
            $locked->price_minor = null;
        }

        // 6) نفس apply: بترجّع الحالة وتصلّح العدد وتكتب سطر reversal
        return $this->apply(
            $locked,
            $locked->status,            // from: الحالة الحالية
            $entry->status_before,      // to: الحالة قبل الحركة القديمة
            LedgerEntryType::Reversal,
            $user,
            null,
            $reason,
            $entry,                     // بيتسجل في reverses_entry_id
        );
    });
}

private function lockCopy(Copy $copy): Copy
{
    return Copy::whereKey($copy->id)->lockForUpdate()->firstOrFail();
}
}
