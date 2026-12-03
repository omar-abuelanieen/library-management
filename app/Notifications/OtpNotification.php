<?php
// app/Notifications/OtpNotification.php
namespace App\Notifications;

use App\Enums\TwoFactorChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Notifications\Contracts\SmsNotification;

class OtpNotification extends Notification implements SmsNotification
{
    public function __construct(public string $code, public TwoFactorChannel $channel) {}

    public function via(object $notifiable): array
    {
        return [$this->channel->routeKey()];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('two_factor.subject'))
            ->line(__('two_factor.intro'))
            ->line($this->code)
            ->line(__('two_factor.expires', ['minutes' => config('two_factor.code_ttl')]));
    }

    public function toSms(object $notifiable): string
    {
        return __('two_factor.sms', [
            'code' => $this->code,
            'minutes' => config('two_factor.code_ttl'),
        ]);
    }
}
