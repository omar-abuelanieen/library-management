<?php
// app/Policies/ReservationPolicy.php
namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    // أي يوزر مسجّل يقدر يحاول. المنع الحقيقي (عضوية، رصيد، تأخير) في EligibilityService
    public function create(User $user): bool
    {
        return true;
    }

    // صاحب الحجز أو الموظف
    public function cancel(User $user, Reservation $reservation): bool
    {
        return $reservation->user_id === $user->id || $user->can('circulation.manage');
    }
}