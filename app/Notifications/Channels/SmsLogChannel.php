<?php
namespace App\Notifications\Channels;

use App\Notifications\Contracts\SmsNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class SmsLogChannel
{
    public function send(object $notifiable, Notification&SmsNotification $notification): void
    {
        $to = $notifiable->routeNotificationFor('sms');

        Log::info("SMS to {$to}: ".$notification->toSms($notifiable));
    }
}
