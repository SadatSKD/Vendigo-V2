<?php

namespace App\Policies;

use App\Models\User;

/**
 * Shared rules for company-owned models (rows with replenisher_id).
 * Extend it, then add only what is special about the model.
 *
 * Admin: may look at everything, changes only what a specific policy allows.
 * Replenisher: full control of own company's rows.   Operator: read own company's rows.
 */
abstract class TenantPolicy
{
    /** Is this model row inside the user's own company? */
    protected function sameCompany(User $user, object $model): bool
    {
        $companyId = $user->companyId();

        return $companyId !== null && (int) $model->replenisher_id === $companyId;
    }

    /** Replenisher of this company (approved company required to change anything). */
    protected function ownsCompanyRow(User $user, object $model): bool
    {
        return $user->isReplenisher() && $this->sameCompany($user, $model) && (bool) $user->ownedReplenisher?->isApproved();
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isReplenisher() || $user->isOperator();
    }

    public function view(User $user, object $model): bool
    {
        return $user->isAdmin() || $this->sameCompany($user, $model);
    }
}
