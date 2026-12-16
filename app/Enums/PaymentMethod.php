<?php
namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Points = 'points';  

    public function touchesDrawer(): bool
    {
        return $this === self::Cash;
    }
}
