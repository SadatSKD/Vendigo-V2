<?php

namespace App\Models;

use App\Support\BelongsToReplenisher;
use App\Support\ImageUrl;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use BelongsToReplenisher, HasFactory;

    protected $guarded = ['id'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** Display URL of the product image (null = show a placeholder). */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => ImageUrl::resolve($this->image_path));
    }

    public function replenisher(): BelongsTo
    {
        return $this->belongsTo(Replenisher::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(MachineSlot::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
