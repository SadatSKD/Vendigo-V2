<?php

namespace App\Models;

use App\Enums\StockSource;
use Database\Factories\StockEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only history row written by StockService. */
class StockEntry extends Model
{
    /** @use HasFactory<StockEntryFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'source' => StockSource::class,
            'recorded_at' => 'datetime',
            'qty_before' => 'integer',
            'qty_after' => 'integer',
        ];
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(MachineSlot::class, 'machine_slot_id');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function delta(): int
    {
        return $this->qty_after - $this->qty_before;
    }
}
