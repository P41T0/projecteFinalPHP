<?php

namespace App\Support;

use Closure;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final class CatalogRules
{
    /**
     * Names and descriptions in every catalog language.
     *
     * @return array<string, string>
     */
    public static function translations(): array
    {
        return [
            'name_ca' => 'required|string|max:100',
            'name_es' => 'required|string|max:100',
            'name_en' => 'required|string|max:100',
            'description_ca' => 'required|string|max:255',
            'description_es' => 'required|string|max:255',
            'description_en' => 'required|string|max:255',
        ];
    }

    /**
     * @return list<string|Closure>
     */
    public static function productImage(): array
    {
        return [
            'bail',
            'required',
            'image',
            'mimes:jpeg,png,jpg,gif,webp',
            'max:2048',
            'dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096',
            function (string $attribute, UploadedFile $file, Closure $fail): void {
                $contents = file_get_contents($file->getRealPath());

                if ($contents === false) {
                    throw new RuntimeException('Unable to read the product image.');
                }

                // GD decoding verifies that the uploaded content can be rendered as an image.
                if (@imagecreatefromstring($contents) === false) {
                    $fail((string) __('validation.image'));
                }
            },
        ];
    }
}
