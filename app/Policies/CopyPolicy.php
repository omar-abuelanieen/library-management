<?php
namespace App\Policies;

use App\Models\Copy;
use App\Models\User;

class CopyPolicy
{
    public function changeStatus(User $user, Copy $copy): bool
    {
        return $user->isStaff();
    }
    public function viewLedger(User $user, ?Copy $copy = null): bool
{
    return $user->isStaff();
}
}
