<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Active = 'active';
    case Collected = 'collected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
}