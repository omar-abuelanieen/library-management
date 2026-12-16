<?php
// app/Services/CashSessionService.php
namespace App\Services;

use App\Exceptions\ConflictException;
use App\Models\CashSession;
use App\Models\CashSessionAdjustment;
use App\Models\MoneyLedgerEntry;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashSessionService
{
    public function open(User $by, int $openingMinor): CashSession
    {
        try {
            return CashSession::create([
                'user_id'       => $by->id,
                'opening_minor' => $openingMinor,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new ConflictException('You already have an open cash session.', 'cash_session_already_open');
        }
    }

    public function close(CashSession $session, int $countedMinor, ?string $note, User $by): CashSession
    {
        return DB::transaction(function () use ($session, $countedMinor, $note) {
            $locked = CashSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isOpen()) {
                throw new ConflictException('This cash session is already closed.', 'cash_session_closed');
            }

            $expected   = $this->expected($locked)['expected'];
            $difference = $countedMinor - $expected;

            if ($difference !== 0 && ($note === null || trim($note) === '')) {
                throw ValidationException::withMessages([
                    'note' => 'A note is required when the counted amount differs from the expected amount.',
                ]);
            }

            $locked->closed_at        = now();
            $locked->counted_minor    = $countedMinor;
            $locked->expected_minor   = $expected;
            $locked->difference_minor = $difference;
            $locked->flagged          = $difference !== 0;
            $locked->closing_note     = $note !== null ? trim($note) : null;
            $locked->save();

            return $locked;
        });
    }

    public function adjust(CashSession $session, int $amountMinor, string $reason, User $by): CashSessionAdjustment
    {
        if ($amountMinor === 0) {
            throw new \InvalidArgumentException('An adjustment cannot be zero.');
        }

        return DB::transaction(function () use ($session, $amountMinor, $reason, $by) {
            CashSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            return CashSessionAdjustment::create([
                'cash_session_id' => $session->id,
                'amount_minor'    => $amountMinor,
                'reason'          => $reason,
                'user_id'         => $by->id,
            ]);
        });
    }

    /**
     *
     * @return array{opening: int, received: int, refunded: int, adjustments: int, expected: int}
     */
    public function expected(CashSession $session): array
    {
        $cash = MoneyLedgerEntry::where('cash_session_id', $session->id)
            ->selectRaw('
                COALESCE(SUM(CASE WHEN amount_minor > 0 THEN amount_minor END), 0) AS received,
                COALESCE(SUM(CASE WHEN amount_minor < 0 THEN -amount_minor END), 0) AS refunded
            ')
            ->first();

        $adjustments = (int) CashSessionAdjustment::where('cash_session_id', $session->id)->sum('amount_minor');

        $received = (int) $cash->received;
        $refunded = (int) $cash->refunded;

        return [
            'opening'     => $session->opening_minor,
            'received'    => $received,
            'refunded'    => $refunded,
            'adjustments' => $adjustments,
            'expected'    => $session->opening_minor + $received - $refunded + $adjustments,
        ];
    }
}
