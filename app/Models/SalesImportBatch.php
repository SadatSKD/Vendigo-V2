<?php

namespace App\Models;

use App\Support\BelongsToReplenisher;
use Database\Factories\SalesImportBatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesImportBatch extends Model
{
    /** @use HasFactory<SalesImportBatchFactory> */
    use BelongsToReplenisher, HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['errors' => 'array'];
    }

    public function replenisher(): BelongsTo
    {
        return $this->belongsTo(Replenisher::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'import_batch_id');
    }
}
