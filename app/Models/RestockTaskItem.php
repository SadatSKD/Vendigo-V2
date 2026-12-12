<?php

namespace App\Models;

use Database\Factories\RestockTaskItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestockTaskItem extends Model
{
    /** @use HasFactory<RestockTaskItemFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'suggested_qty' => 'integer',
            'restocked_qty' => 'integer',
            'collected_at' => 'datetime',
            'done_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(RestockTask::class, 'restock_task_id');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(MachineSlot::class, 'machine_slot_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
