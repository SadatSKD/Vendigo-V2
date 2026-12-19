<?php

namespace App\Policies;

use App\Models\User;

/**
 * Shared rules for company-owned models (rows with distributor_id).
 * Extend it, then add only what is special about the model.
 *
 * Admin: may look at everything, changes only what a specific policy allows.
 * Distributor: full control of own company's rows.   Operator: read own company's rows.
 */
abstract class TenantPolicy
{
    /** Is this model row inside the user's own company? */
    protected function sameCompany(User $user, object $model): bool
    {
        $companyId = $user->companyId();

        return $companyId !== null && (int) $model->distributor_id === $companyId;
    }

    /** Distributor of this company (approved company required to change anything). */
    protected function ownsCompanyRow(User $user, object $model): bool
    {
        return $user->isDistributor() && $this->sameCompany($user, $model) && (bool) $user->ownedDistributor?->isApproved();
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isDistributor() || $user->isOperator();
    }

    public function view(User $user, object $model): bool
    {
        return $user->isAdmin() || $this->sameCompany($user, $model);
    }
}
