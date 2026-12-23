<?php

namespace App\Policies;

use App\Models\Machine;
use App\Models\User;

class MachinePolicy extends TenantPolicy
{
    /** Operators only see machines assigned to them; distributors all of their company's. */
    public function view(User $user, object $machine): bool
    {
        if ($user->isOperator()) {
            return $this->sameCompany($user, $machine) && $machine->assigned_operator_id === $user->id;
        }

        return parent::view($user, $machine);
    }

    /** Only Vendigo adds, moves or retires machines. */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Machine $machine): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Machine $machine): bool
    {
        return $user->isAdmin();
    }

    /** Slots, stock levels, thresholds, operator assignment: the operating company's job. */
    public function manage(User $user, Machine $machine): bool
    {
        return $this->ownsCompanyRow($user, $machine);
    }

    /** Doing the physical restock (operator) or planning it (distributor). */
    public function restock(User $user, Machine $machine): bool
    {
        return $this->ownsCompanyRow($user, $machine)
            || ($user->isOperator() && $this->view($user, $machine));
    }
}
