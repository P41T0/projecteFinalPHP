<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property string $user_id
 * @property string $store_id
 * @property bool|int $is_open
 */
class Order extends Model
{
    use HasUuids;

    protected $table = 'orders';

    protected $fillable = [
        'user_id',
        'store_id',
        'is_open',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuari(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsToMany<Product, $this, OrderLine>
     */
    public function productes(): BelongsToMany
    {
        // The order_lines pivot stores the quantity of each product in the order.
        return $this->belongsToMany(Product::class, 'order_lines')
            ->using(OrderLine::class)
            ->withPivot('quantity');
    }
}
