<?php

namespace App\Models;

use App\Enums\FaultCategory;
use App\Enums\FaultSource;
use App\Enums\FaultStatus;
use App\Enums\FaultType;
use App\Enums\Severity;
use App\Services\AuditLogger;
use App\Support\BelongsToDistributor;
use Database\Factories\FaultFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fault extends Model
{
    /** @use HasFactory<FaultFactory> */
    use BelongsToDistributor, HasFactory;

    /** Company is set explicitly (from the machine / payer), never from whoever is logged in. */
    public static function autoFillsDistributor(): bool
    {
        return false;
    }

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'reported', 'source' => 'web', 'severity' => 'medium'];

    protected function casts(): array
    {
        return [
            'type' => FaultType::class,
            'category' => FaultCategory::class,
            'severity' => Severity::class,
            'source' => FaultSource::class,
            'status' => FaultStatus::class,
            'escalated_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (self $fault) {
            $changes = $fault->getChanges();
            if (array_key_exists('status', $changes)) {
                app(AuditLogger::class)->log('fault.status_changed', $fault, ['before' => ['status' => $fault->getOriginal('status')], 'after' => ['status' => $changes['status']]]);
            }
        });
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
