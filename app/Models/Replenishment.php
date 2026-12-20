<?php

namespace App\Models;

use App\Support\BelongsToReplenisher;
use Database\Factories\ReplenishmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A completed restock (history). Create through ReplenishmentRecorder. */
class Replenishment extends Model
{
    /** @use HasFactory<ReplenishmentFactory> */
    use BelongsToReplenisher, HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['performed_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(RestockTask::class, 'restock_task_id');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function replenisher(): BelongsTo
    {
        return $this->belongsTo(Replenisher::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReplenishmentItem::class);
    }
}
