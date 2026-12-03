<?php
namespace App\Enums;

enum TwoFactorPurpose: string
{
    case Login = 'login';
    case Confirmation = 'confirmation';   
    case Phone = 'phone';
}
