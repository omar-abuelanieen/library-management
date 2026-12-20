<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function pay(User $user, Invoice $invoice): bool
    {
        return (int) $invoice->user_id === (int) $user->id;
    }

    public function takeCash(User $user, Invoice $invoice): bool
    {
        return $user->hasAnyRole(['librarian', 'admin']);
    }

    public function viewPayments(User $user, Invoice $invoice): bool
    {
        return $this->pay($user, $invoice) || $this->takeCash($user, $invoice);
    }
}
