<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use LogicException;

/**
 * @property string|null $user_id
 * @property string $store_id
 * @property bool|int $is_open
 * @property CarbonInterface|null $collected_at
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

    protected function casts(): array
    {
        return [
            'collected_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * @return BelongsToMany<Product, $this, OrderLine>
     */
    public function products(): BelongsToMany
    {
        // The order_lines pivot stores the quantity of each product in the order.
        return $this->belongsToMany(Product::class, 'order_lines')
            ->using(OrderLine::class)
            ->withPivot('quantity', 'unit_price');
    }

    public function confirmedTotal(): string
    {
        $total = '0.00';
        foreach ($this->products as $product) {
            if (! $product->pivot instanceof OrderLine) {
                throw new LogicException('A confirmed order has an invalid order line.');
            }
            $unitPrice = $product->pivot->unit_price;
            if ($unitPrice === null) {
                throw new LogicException('A confirmed order line has no saved unit price.');
            }
            $total = bcadd($total, bcmul($unitPrice, (string) $product->pivot->quantity, 2), 2);
        }

        return $total;
    }
}
