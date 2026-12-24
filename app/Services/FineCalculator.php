<?php

namespace App\Services;

use Carbon\CarbonInterface;

final class FineCalculator
{
    public function lateDays(CarbonInterface $dueAt, CarbonInterface $until, int $graceDays = 0): int
    {
        if ($until->getTimestamp() <= $dueAt->copy()->addDays($graceDays)->getTimestamp()) {
            return 0;
        }

        return (int) ceil(($until->getTimestamp() - $dueAt->getTimestamp()) / 86400);
    }

    public function lostAmount(?int $copyPriceMinor, int $defaultMinor): int
    {
        return ($copyPriceMinor !== null && $copyPriceMinor > 0) ? $copyPriceMinor : $defaultMinor;
    }

    public function lateAmount(int $days, int $ratePerDayMinor, int $lostAmountMinor): int
    {
        return min($days * $ratePerDayMinor, $lostAmountMinor);
    }

    public function refundOnFound(int $lostAmountMinor, int $lateAmountMinor): int
    {
        return max(0, $lostAmountMinor - $lateAmountMinor);
    }
}
