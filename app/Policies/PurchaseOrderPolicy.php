<?php
namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;

class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool { return $user->isStaff(); }
    public function view(User $user, PurchaseOrder $order): bool { return $user->isStaff(); }
    public function create(User $user): bool { return $user->isStaff(); }
    public function update(User $user, PurchaseOrder $order): bool { return $user->isStaff(); }
    public function place(User $user, PurchaseOrder $order): bool { return $user->isStaff(); }
    public function cancel(User $user, PurchaseOrder $order): bool { return $user->isStaff(); }
    public function receive(User $user, PurchaseOrder $order): bool
{
    return $user->isStaff();
}
}
