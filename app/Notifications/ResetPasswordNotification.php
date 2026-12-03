<?php
// app/Notifications/ResetPasswordNotification.php
namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('password_reset.subject'))
            ->line(__('password_reset.intro'))
            ->line($this->token)
            ->line(__('password_reset.expires', [
                'minutes' => config('auth.passwords.users.expire'),
            ]));
    }
}
