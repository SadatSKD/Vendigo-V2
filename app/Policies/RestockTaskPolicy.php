<?php

namespace App\Policies;

use App\Models\RestockTask;
use App\Models\User;

class RestockTaskPolicy extends TenantPolicy
{
    /** Operators see only tasks assigned to them. */
    public function view(User $user, object $task): bool
    {
        if ($user->isOperator()) {
            return $this->sameCompany($user, $task) && $task->operator_id === $user->id;
        }

        return parent::view($user, $task);
    }

    public function create(User $user): bool
    {
        return $user->isReplenisher() && (bool) $user->ownedReplenisher?->isApproved();
    }

    public function assign(User $user, RestockTask $task): bool
    {
        return $this->ownsCompanyRow($user, $task);
    }

    /** The assigned operator does the work and ticks the checklist. */
    public function complete(User $user, RestockTask $task): bool
    {
        return $user->isOperator() && $this->view($user, $task);
    }
}
