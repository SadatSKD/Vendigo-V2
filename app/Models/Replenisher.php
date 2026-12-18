<?php

namespace App\Models;

use App\Enums\ReplenisherStatus;
use App\Enums\Role;
use App\Support\ImageUrl;
use Database\Factories\ReplenisherFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A company that operates Vendigo machines (PRAN, Akij, ...). The "tenant" of the platform. */
class Replenisher extends Model
{
    /** @use HasFactory<ReplenisherFactory> */
    use HasFactory;

    protected $guarded = ['id']; // always fill from $request->validated()

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'status' => ReplenisherStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function isApproved(): bool
    {
        return $this->status === ReplenisherStatus::Approved;
    }

    /** Display URL of the company logo (null = show initials). */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => ImageUrl::resolve($this->logo_path, 200));
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Operators employed by this company. */
    public function operators(): HasMany
    {
        return $this->hasMany(User::class)->where('role', Role::Operator->value);
    }

    public function machines(): HasMany
    {
        return $this->hasMany(Machine::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(MachineAllocation::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function faults(): HasMany
    {
        return $this->hasMany(Fault::class);
    }

    public function restockTasks(): HasMany
    {
        return $this->hasMany(RestockTask::class);
    }

    public function replenishments(): HasMany
    {
        return $this->hasMany(Replenishment::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }
}
