<?php

namespace App\Support;

use App\Models\Replenisher;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Put this on every model that has a `replenisher_id` column (a company's own data).
 *
 *   - Global TenantScope: a company user can only query their own company's rows.
 *   - Auto-fills replenisher_id on create for company users.
 *   - Refuses to save a row for a different company (defence in depth against a forged id).
 *
 * Escape hatches (use deliberately, and authorize in the controller):
 *   Model::withoutTenancy()     everything, any company (admin screens, jobs, public pages)
 *   Model::forCompany($id)      explicitly one company, ignoring who is logged in
 *
 * Child tables without their own replenisher_id (slots, items, stock entries) are reached
 * through their parent, which is scoped. Never query them by id from user input directly.
 */
trait BelongsToReplenisher
{
    public static function bootBelongsToReplenisher(): void
    {
        static::addGlobalScope(new TenantScope);

        static::saving(function ($model) {
            $user = Auth::user();

            if (! $user || ! ($user->isReplenisher() || $user->isOperator())) {
                return;
            }

            $companyId = $user->companyId();

            if ($model->replenisher_id === null && static::autoFillsReplenisher()) {
                $model->replenisher_id = $companyId;
            }

            if ($model->replenisher_id !== null && (int) $model->replenisher_id !== $companyId) {
                throw new AuthorizationException('Cannot write data for another company.');
            }
        });
    }

    /** Override and return false where the company is derived (e.g. from the machine) and set explicitly. */
    public static function autoFillsReplenisher(): bool
    {
        return true;
    }

    public function scopeWithoutTenancy(Builder $query): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class);
    }

    public function scopeForCompany(Builder $query, Replenisher|int $company): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)
            ->where($this->qualifyColumn('replenisher_id'), $company instanceof Replenisher ? $company->id : $company);
    }
}
