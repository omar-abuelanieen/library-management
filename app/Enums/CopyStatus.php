<?php
namespace App\Enums;

enum CopyStatus : String
{
    case Available ='available';
    case Borrowed ='borrowed';
    case Reserved ='reserved';
    case Lost ='lost';
    case Withdrawn ='withdrawn';
    case ForSale ='for_sale';
    case HeldForOrder ='held_for_order';
    case Sold ='sold';
    case Moved ='moved';



public function countAsAvailable():bool
{
    return $this ===self::Available;
}
public static function availabilityChange(?self $from, self $to): int
{
 return (int) $to->countAsAvailable() - (int) ($from?->countAsAvailable() ?? false);
}

}
