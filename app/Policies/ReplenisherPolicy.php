<?php

namespace App\Policies;

use App\Models\Replenisher;
use App\Models\User;

/** The company itself (profile, operators, review by Vendigo). */
class ReplenisherPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Replenisher $company): bool
    {
        return $user->isAdmin() || $user->companyId() === $company->id;
    }

    public function update(User $user, Replenisher $company): bool
    {
        return $user->isReplenisher() && $user->companyId() === $company->id;
    }

    /** Approve / reject / suspend: Vendigo only. */
    public function review(User $user, Replenisher $company): bool
    {
        return $user->isAdmin();
    }

    /** Create and manage this company's operators. */
    public function manageOperators(User $user, Replenisher $company): bool
    {
        return $user->isReplenisher() && $user->companyId() === $company->id && $company->isApproved();
    }
}
