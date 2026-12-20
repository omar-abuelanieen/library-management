<?php

namespace App\Enums;

enum BlockReason: string
{
    case NoActiveMembership = 'no_active_membership';
    case OverdueBorrowing = 'overdue_borrowing';
    case BorrowingLimitReached = 'borrowing_limit_reached';
    case ReservationLimitReached = 'reservation_limit_reached';
    case BalanceOverLimit ='balance_over_limit';
}