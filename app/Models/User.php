<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Deliberately NOT fillable: role, status, user_code, distributor_id.
     * Set those explicitly (forceFill / attribute assignment) in trusted code only.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

    protected $attributes = [
        'role' => 'user',
        'status' => 'active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'invite_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'status' => UserStatus::class,
            'invite_expires_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    // ---- Role helpers -------------------------------------------------

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isDistributor(): bool
    {
        return $this->role === Role::Distributor;
    }

    public function isOperator(): bool
    {
        return $this->role === Role::Operator;
    }

    public function isRegularUser(): bool
    {
        return $this->role === Role::User;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /** Route name of this user's home page (their role dashboard). */
    public function homeRoute(): string
    {
        return match ($this->role) {
            Role::Admin => 'admin.dashboard',
            Role::Distributor => 'company.dashboard',
            Role::Operator => 'operator.dashboard',
            default => 'account.dashboard',
        };
    }

    /**
     * The company (distributor) this user acts for:
     * distributor => the company they own; operator => the company that employs them.
     * Admins and regular users have none.
     */
    public function companyId(): ?int
    {
        return match ($this->role) {
            Role::Distributor => $this->ownedDistributor?->id,
            Role::Operator => $this->distributor_id,
            default => null,
        };
    }

    // ---- Relations ----------------------------------------------------

    /** Operator -> the company that employs them. */
    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    /** Distributor user -> the company they own. */
    public function ownedDistributor(): HasOne
    {
        return $this->hasOne(Distributor::class, 'owner_user_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(MachineApplication::class, 'applicant_user_id');
    }

    /** Machines this operator is assigned to. */
    public function assignedMachines(): HasMany
    {
        return $this->hasMany(Machine::class, 'assigned_operator_id');
    }

    public function restockTasks(): HasMany
    {
        return $this->hasMany(RestockTask::class, 'operator_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'payer_user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
