<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Limits queries to the logged-in company user's own company.
 *
 *  - replenisher / operator  -> only rows with replenisher_id = their company (none at all if they have no company)
 *  - admin, regular user, guest, queue jobs, console, machine API -> not restricted here (policies and
 *    explicit queries decide). The scope only ever NARROWS what a company user can reach.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user || ! ($user->isReplenisher() || $user->isOperator())) {
            return;
        }

        $companyId = $user->companyId();

        $companyId === null
            ? $builder->whereRaw('1 = 0')
            : $builder->where($model->qualifyColumn('replenisher_id'), $companyId);
    }
}
