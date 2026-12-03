<?php
// app/Listeners/SendTwoFactorCode.php
namespace App\Listeners;

use App\Events\TwoFactorCodeIssued;
use App\Models\TwoFactorChallenge;
use App\Notifications\OtpNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class SendTwoFactorCode implements ShouldQueue
{
    public int $tries = 3;

    public bool $afterCommit = true;

    public function backoff(): array
    {
        return [5, 30];
    }

    public function handle(TwoFactorCodeIssued $event): void
    {
        $alive = TwoFactorChallenge::whereKey($event->challengeId)->whereNull('consumed_at')->exists();

        if (! $alive) {
            return;
        }

        Notification::route($event->channel->routeKey(), $event->destination)
            ->notify((new OtpNotification($event->code, $event->channel))->locale($event->locale));
    }
}
