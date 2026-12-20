<?php
namespace App\Exceptions;

use App\Enums\BlockReason;
use Exception;

class NotEligibleException extends Exception
{
    /** @param  array<int, BlockReason>  $reasons */
    public function __construct(public readonly array $reasons)
    {
        parent::__construct(__('circulation.not_eligible'));
    }

    public function details(): array
    {
        return array_map(fn (BlockReason $reason) => [
            'code' => $reason->value,
            'message' => __('circulation.block.'.$reason->value),
        ], $this->reasons);
    }
}