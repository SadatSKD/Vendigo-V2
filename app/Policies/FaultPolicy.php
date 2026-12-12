<?php

namespace App\Policies;

use App\Enums\FaultCategory;
use App\Models\Fault;
use App\Models\User;

class FaultPolicy extends TenantPolicy
{
    /** Reporters can also follow up on their own report. */
    public function view(User $user, object $fault): bool
    {
        if ($fault->reported_by !== null && $fault->reported_by === $user->id) {
            return true;
        }

        if ($user->isOperator()) {
            return $this->sameCompany($user, $fault)
                && ($fault->assigned_to === $user->id || $fault->machine?->assigned_operator_id === $user->id);
        }

        return parent::view($user, $fault);
    }

    /** Anyone (even a guest) may report; this is for logged-in users with the form. */
    public function create(?User $user): bool
    {
        return true;
    }

    /** Update status / notes. Operators may only fix minor faults on their machines. */
    public function update(User $user, Fault $fault): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isReplenisher()) {
            return $this->sameCompany($user, $fault);
        }

        return $user->isOperator()
            && $this->view($user, $fault)
            && $fault->category === FaultCategory::Minor;
    }

    /** Hardware problems are handed up to the company, then to Vendigo. */
    public function escalate(User $user, Fault $fault): bool
    {
        return ($user->isOperator() || $user->isReplenisher())
            && $this->view($user, $fault);
    }
}
