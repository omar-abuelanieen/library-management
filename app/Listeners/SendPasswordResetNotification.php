<?php
namespace App\Listeners;

use App\Events\PasswordResetRequested;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Password;

class SendPasswordResetNotification implements ShouldQueue
{
    public int $tries = 3;

    // لو الـ event اترفع جوه transaction، الـ job ميشتغلش غير بعد الـ commit
    public bool $afterCommit = true;

    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(PasswordResetRequested $event): void
    {
        $user = User::where('email', $event->email)->first();

        if (! $user) {
            return;
        }

        $token = Password::createToken($user);

        $user->notify(new ResetPasswordNotification($token));
    }
}
