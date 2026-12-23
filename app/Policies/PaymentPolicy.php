<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // list is always narrowed in the query (own payments / own company)
    }

    /** The payer, Vendigo, or the company the payment is for (distributors only). */
    public function view(User $user, Payment $payment): bool
    {
        return $user->isAdmin()
            || $payment->payer_user_id === $user->id
            || ($user->isDistributor() && $payment->distributor_id !== null && $payment->distributor_id === $user->companyId());
    }
}
