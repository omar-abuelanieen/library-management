<?php
namespace App\Events;


class PasswordResetRequested
{
    public function __construct(public readonly string $email){}
}
