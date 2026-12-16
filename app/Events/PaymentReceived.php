<?php
namespace App\Events;

use App\Models\PaymentAttempt;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class PaymentReceived
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly PaymentAttempt $attempt) {}
}
