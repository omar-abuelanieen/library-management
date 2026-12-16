<?php
namespace App\Enums;

enum PaymentGatewayName: string
{
    case Cash = 'cash';
    case Fake = 'fake';
    case Paymob = 'paymob';   
}
