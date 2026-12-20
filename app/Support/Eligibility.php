<?php
namespace App\Support;

use App\Enums\BlockReason;
use App\Models\Membership;

final class Eligibility
{
    /** @param  array<int, BlockReason>  $reasons */
    public function __construct(
        public readonly ?Membership $membership,
        public readonly array $reasons,
    ) {}

    public function allowed(): bool
    {
        return $this->reasons === [];
    }
}