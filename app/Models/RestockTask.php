<?php

namespace App\Models;

use App\Enums\TaskSource;
use App\Enums\TaskStatus;
use App\Support\BelongsToReplenisher;
use Database\Factories\RestockTaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RestockTask extends Model
{
    /** @use HasFactory<RestockTaskFactory> */
    use BelongsToReplenisher, HasFactory;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'pending', 'source' => 'manual'];

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'source' => TaskSource::class,
            'scheduled_for' => 'date',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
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

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(RestockNotice::class, 'notice_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RestockTaskItem::class);
    }

    public function replenishment(): HasOne
    {
        return $this->hasOne(Replenishment::class);
    }
}
