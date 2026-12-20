<?php

namespace App\Models;

use App\Enums\AllocationStatus;
use App\Support\BelongsToReplenisher;
use Database\Factories\MachineAllocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** The right of a replenisher to operate one machine until `valid_until`. */
class MachineAllocation extends Model
{
    /** @use HasFactory<MachineAllocationFactory> */
    use BelongsToReplenisher, HasFactory;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'pending_payment', 'fee_waived' => false];

    protected function casts(): array
    {
        return [
            'status' => AllocationStatus::class,
            'starts_at' => 'datetime',
            'valid_until' => 'datetime',
            'fee_waived' => 'boolean',
        ];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function replenisher(): BelongsTo
    {
        return $this->belongsTo(Replenisher::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(MachineApplication::class, 'application_id');
    }

    /** Renewal payments (application fee payments hang off the application). */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }
}
