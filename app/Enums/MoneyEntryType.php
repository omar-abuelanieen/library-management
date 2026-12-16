<?php
namespace App\Enums;

enum MoneyEntryType: string
{
    case PaymentReceived = 'payment_received';
    case RefundIssued = 'refund_issued';
}
