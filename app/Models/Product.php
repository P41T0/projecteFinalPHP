<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name_ca
 * @property string $name_es
 * @property string $name_en
 * @property string $description_ca
 * @property string $description_es
 * @property string $description_en
 * @property numeric-string $price
 * @property string $section_id
 * @property bool|int $is_visible
 * @property-read StoreInventory|OrderLine $pivot
 */
class Product extends Model
{
    use HasUuids;

    protected $table = 'products';

    protected $fillable = [
        'name_ca',
        'name_es',
        'name_en',
        'description_ca',
        'description_es',
        'description_en',
        'price',
        'section_id',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    /**
     * Gallery images, main image first.
     *
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    /**
     * @return BelongsToMany<Store, $this, StoreInventory>
     */
    public function stores(): BelongsToMany
    {
        // Expose per-store stock through the store_inventory pivot.
        return $this->belongsToMany(Store::class, 'store_inventory')
            ->using(StoreInventory::class)
            ->withPivot('quantity');
    }

    /**
     * @return BelongsToMany<Order, $this, OrderLine>
     */
    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_lines')
            ->using(OrderLine::class)
            ->withPivot('quantity', 'unit_price');
    }
}
