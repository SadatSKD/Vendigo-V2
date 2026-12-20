<?php

namespace App\Models;

use Database\Factories\ReplenishmentItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReplenishmentItem extends Model
{
    /** @use HasFactory<ReplenishmentItemFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'qty_before' => 'integer',
            'qty_added' => 'integer',
            'qty_after' => 'integer',
        ];
    }

    public function replenishment(): BelongsTo
    {
        return $this->belongsTo(Replenishment::class);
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
