<?php
namespace App\Enums;

enum InvoiceEventType: string
{
    case Cancelled = 'cancelled';
    case Void = 'void';
}
