<?php

namespace App\Models;

use App\Enums\SaleSource;
use App\Support\BelongsToDistributor;
use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use BelongsToDistributor, HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'source' => SaleSource::class,
            'unit_price' => 'decimal:2',
            'total' => 'decimal:2',
            'quantity' => 'integer',
            'sold_at' => 'datetime',
        ];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(MachineSlot::class, 'machine_slot_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(SalesImportBatch::class, 'import_batch_id');
    }
}
