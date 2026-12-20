<?php
namespace App\Services;

use App\Enums\BlockReason;
use App\Enums\InvoiceStatus;
use App\Exceptions\NotEligibleException;
use App\Models\Borrowing;
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\User;
use App\Support\Eligibility;
use App\Settings\CirculationSettings;


class EligibilityService
{
    public function __construct(
    private InvoiceBalance $balances,
    private CirculationSettings $settings,
) {}

    public function check(User $member): Eligibility
    {
        $membership = Membership::active()
            ->where('user_id', $member->id)
            ->orderByDesc('expires_at')
            ->first();

        $reasons = [];

        if (! $membership) {
            $reasons[] = BlockReason::NoActiveMembership;
        }

        if ($this->outstandingBalance($member) > $this->settings->balance_limit_minor) {
            $reasons[] = BlockReason::BalanceOverLimit;
        }

        if (Borrowing::overdue()->where('user_id', $member->id)->exists()) {
            $reasons[] = BlockReason::OverdueBorrowing;
        }

        return new Eligibility($membership, $reasons);
    }

    public function assertAllowed(User $member): Eligibility
    {
        $eligibility = $this->check($member);

        if (! $eligibility->allowed()) {
            throw new NotEligibleException($eligibility->reasons);
        }

        return $eligibility;
    }

    private function outstandingBalance(User $member): int
    {
        $ids = Invoice::where('user_id', $member->id)->pluck('id')->all();

        $total = 0;

        foreach ($this->balances->forMany($ids) as $row) {
            if (! in_array($row['status'], [InvoiceStatus::Cancelled, InvoiceStatus::Void], true)) {
                $total += max(0, $row['balance']);
            }
        }

        return $total;
    }
}
