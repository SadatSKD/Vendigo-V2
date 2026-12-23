<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/** A company's own product catalogue. Admin can look, only the company edits. */
class ProductPolicy extends TenantPolicy
{
    public function create(User $user): bool
    {
        return $user->isDistributor() && (bool) $user->ownedDistributor?->isApproved();
    }

    public function update(User $user, Product $product): bool
    {
        return $this->ownsCompanyRow($user, $product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->ownsCompanyRow($user, $product);
    }
}
