<?php

namespace App\Models;

use App\Enums\MachineLifecycle;
use App\Enums\OperationalStatus;
use App\Support\BelongsToDistributor;
use Database\Factories\MachineFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A vending machine. Vendigo owns it; distributor_id is the company currently allowed to operate it.
 *
 * Never write `operational_status` directly: call MachineStatusService::refresh().
 */
class Machine extends Model
{
    /** @use HasFactory<MachineFactory> */
    use BelongsToDistributor, HasFactory, SoftDeletes;

    /** Company is set explicitly (from the machine / payer), never from whoever is logged in. */
    public static function autoFillsDistributor(): bool
    {
        return false;
    }

    protected $guarded = ['id', 'api_token_hash'];

    protected $attributes = ['lifecycle' => 'available'];

    protected $hidden = ['api_token_hash'];

    protected function casts(): array
    {
        return [
            'lifecycle' => MachineLifecycle::class,
            'operational_status' => OperationalStatus::class,
            'lat' => 'float',
            'lng' => 'float',
            'last_reported_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    // ---- Scopes -------------------------------------------------------

    /** Machines in Vendigo's pool that someone can still apply for. */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->withoutTenancy()->where('lifecycle', MachineLifecycle::Available->value);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('lifecycle', MachineLifecycle::Active->value);
    }

    /** Machines that appear on the public map (everything except retired). */
    public function scopeVisibleOnMap(Builder $query): Builder
    {
        // Public by nature: every company's machines show on the finder, so tenancy is lifted here.
        return $query->withoutTenancy()->where('lifecycle', '!=', MachineLifecycle::Retired->value)
            ->whereNotNull('lat')->whereNotNull('lng');
    }

    public function isSelling(): bool
    {
        return $this->lifecycle === MachineLifecycle::Active;
    }

    // ---- Relations ----------------------------------------------------

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function assignedOperator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_operator_id');
    }

    /** Create a new API token for this machine. Only the hash is stored, so the plain token is shown once. */
    public function issueApiToken(): string
    {
        $token = bin2hex(random_bytes(24));
        $this->forceFill(['api_token_hash' => hash('sha256', $token)])->save();

        return $token;
    }

    public function slots(): HasMany
    {
        return $this->hasMany(MachineSlot::class)->orderBy('slot_code');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(MachineApplication::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(MachineAllocation::class);
    }

    /** The most recent allocation (the current one in normal operation). */
    public function currentAllocation(): HasOne
    {
        return $this->hasOne(MachineAllocation::class)->latestOfMany();
    }

    public function stockEntries(): HasMany
    {
        return $this->hasMany(StockEntry::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function faults(): HasMany
    {
        return $this->hasMany(Fault::class);
    }

    public function restockNotices(): HasMany
    {
        return $this->hasMany(RestockNotice::class);
    }

    public function restockTasks(): HasMany
    {
        return $this->hasMany(RestockTask::class);
    }

    public function replenishments(): HasMany
    {
        return $this->hasMany(Replenishment::class);
    }
}
