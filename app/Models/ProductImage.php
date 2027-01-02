<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $product_id
 * @property string $path
 * @property string|null $small_path
 * @property string|null $large_path
 * @property int $position
 */
class ProductImage extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'path',
        'small_path',
        'large_path',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /** The suffix keeps a variant from overwriting a WebP original. */
    public static function variantPath(string $path, string $size): string
    {
        $directory = pathinfo($path, PATHINFO_DIRNAME);
        $name = pathinfo($path, PATHINFO_FILENAME)."-{$size}.webp";

        return $directory === '.' ? $name : "{$directory}/{$name}";
    }

    /** @return list<string> */
    public function files(): array
    {
        return array_values(array_filter([$this->path, $this->small_path, $this->large_path]));
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
