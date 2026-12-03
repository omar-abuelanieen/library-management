<?php
namespace App\Notifications\Contracts;

interface SmsNotification
{
    public function toSms(object $notifiable): string;
}
