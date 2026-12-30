<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property string $id
 * @property string $town
 * @property string $address
 * @property string $email
 * @property string $phone
 */
class Store extends Model
{
    use HasUuids;

    protected $table = 'stores';

    protected $fillable = [
        'town',
    ];

    /**
     * @return BelongsToMany<Product, $this, StoreInventory>
     */
    public function productes(): BelongsToMany
    {
        // The store_inventory pivot stores the available quantity for each product.
        return $this->belongsToMany(Product::class, 'store_inventory')
            ->using(StoreInventory::class)
            ->withPivot('quantity');
    }
}
