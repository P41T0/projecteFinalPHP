<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property int $quantity
 */
class StoreInventory extends Pivot
{
    use HasUuids;

    protected $fillable = [
        'quantity',
    ];
}
