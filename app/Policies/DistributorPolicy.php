<?php

namespace App\Policies;

use App\Models\Distributor;
use App\Models\User;

/** The company itself (profile, operators, review by Vendigo). */
class DistributorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Distributor $company): bool
    {
        return $user->isAdmin() || $user->companyId() === $company->id;
    }

    public function update(User $user, Distributor $company): bool
    {
        return $user->isDistributor() && $user->companyId() === $company->id;
    }

    /** Approve / reject / suspend: Vendigo only. */
    public function review(User $user, Distributor $company): bool
    {
        return $user->isAdmin();
    }

    /** Create and manage this company's operators. */
    public function manageOperators(User $user, Distributor $company): bool
    {
        return $user->isDistributor() && $user->companyId() === $company->id && $company->isApproved();
    }
}
