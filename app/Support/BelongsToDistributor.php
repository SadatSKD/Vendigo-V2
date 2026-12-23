<?php

namespace App\Support;

use App\Models\Distributor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Put this on every model that has a `distributor_id` column (a company's own data).
 *
 *   - Global TenantScope: a company user can only query their own company's rows.
 *   - Auto-fills distributor_id on create for company users.
 *   - Refuses to save a row for a different company (defence in depth against a forged id).
 *
 * Escape hatches (use deliberately, and authorize in the controller):
 *   Model::withoutTenancy()     everything, any company (admin screens, jobs, public pages)
 *   Model::forCompany($id)      explicitly one company, ignoring who is logged in
 *
 * Child tables without their own distributor_id (slots, items, stock entries) are reached
 * through their parent, which is scoped. Never query them by id from user input directly.
 */
trait BelongsToDistributor
{
    public static function bootBelongsToDistributor(): void
    {
        static::addGlobalScope(new TenantScope);

        static::saving(function ($model) {
            $user = Auth::user();

            if (! $user || ! ($user->isDistributor() || $user->isOperator())) {
                return;
            }

            $companyId = $user->companyId();

            if ($model->distributor_id === null && static::autoFillsDistributor()) {
                $model->distributor_id = $companyId;
            }

            if ($model->distributor_id !== null && (int) $model->distributor_id !== $companyId) {
                throw new AuthorizationException('Cannot write data for another company.');
            }
        });
    }

    /** Override and return false where the company is derived (e.g. from the machine) and set explicitly. */
    public static function autoFillsDistributor(): bool
    {
        return true;
    }

    public function scopeWithoutTenancy(Builder $query): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class);
    }

    public function scopeForCompany(Builder $query, Distributor|int $company): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)
            ->where($this->qualifyColumn('distributor_id'), $company instanceof Distributor ? $company->id : $company);
    }
}
