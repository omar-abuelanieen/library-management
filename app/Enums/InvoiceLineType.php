<?php
namespace App\Enums;

enum InvoiceLineType: string
{
    case Membership = 'membership';
    case Fine = 'fine';
    case Purchase = 'purchase';
    case Other ='other';
}
