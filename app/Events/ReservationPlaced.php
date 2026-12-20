<?php
namespace App\Events;

class ReservationPlaced
{
    public function __construct(public readonly int $reservationId) {}
}