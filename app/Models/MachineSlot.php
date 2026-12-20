<?php

namespace App\Models;

use Database\Factories\MachineSlotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One column of a machine holding one product.
 *
 * Never write `current_qty` directly: use StockService (it locks the row, validates, logs and broadcasts).
 */
class MachineSlot extends Model
{
    /** @use HasFactory<MachineSlotFactory> */
    use HasFactory;

    protected $guarded = ['id', 'current_qty'];

    protected $attributes = ['capacity' => 10, 'current_qty' => 0];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'current_qty' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stockEntries(): HasMany
    {
        return $this->hasMany(StockEntry::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function isEmpty(): bool
    {
        return $this->current_qty <= 0;
    }
}
