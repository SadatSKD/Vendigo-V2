<?php

namespace App\Policies;

use App\Models\User;

/** Sales are read-only for people; they are written by the machine API or a company's CSV import. */
class SalePolicy extends TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isReplenisher();
    }

    public function view(User $user, object $sale): bool
    {
        return $user->isAdmin() || ($user->isReplenisher() && $this->sameCompany($user, $sale));
    }

    public function import(User $user): bool
    {
        return $user->isReplenisher() && (bool) $user->ownedReplenisher?->isApproved();
    }
}
