<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name_ca
 * @property string $name_es
 * @property string $name_en
 * @property string $description_ca
 * @property string $description_es
 * @property string $description_en
 * @property bool|int $is_visible
 */
class Section extends Model
{
    use HasUuids;

    protected $table = 'sections';

    protected $fillable = [
        'name_ca',
        'name_es',
        'name_en',
    ];

    /**
     * @return HasMany<Product, $this>
     */
    public function productes(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
