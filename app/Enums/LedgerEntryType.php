<?php
namespace App\Enums;

enum LedgerEntryType: string
{
    case Received = 'received';
    case Lost = 'lost';
    case Withdrawn = 'withdrawn';
    case MarkedForSale = 'marked_for_sale';
    case Reversal = 'reversal';
    case ReservationReleased ='reservation_released';
    case Reserved= 'resered';
    case Moved='moved';
    case Returned = 'returned';
    case Found = 'found';
    case Borrowed = 'borrowed';
}
