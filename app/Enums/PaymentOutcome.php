<?php

namespace App\Enums;

enum PaymentOutcome: string
{
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Pending = 'pending';
}
