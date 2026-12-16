<?php
namespace App\Events;

use App\Models\Refund;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class RefundIssued
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Refund $refund) {}
}
