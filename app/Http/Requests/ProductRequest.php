<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class ProductRequest extends AdminRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name_ca' => 'required|string|max:100',
            'name_es' => 'required|string|max:100',
            'name_en' => 'required|string|max:100',
            'description_ca' => 'required|string|max:255',
            'description_es' => 'required|string|max:255',
            'description_en' => 'required|string|max:255',
            'image' => $this->imageRules(),
            'price' => ['required', 'numeric', 'gte:0', 'lte:1000000', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'section_id' => 'required|uuid|exists:sections,id',
        ];
    }

    /**
     * @return array<int, string|Closure>
     */
    private function imageRules(): array
    {
        return [
            'bail',
            'nullable',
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
                $image = @imagecreatefromstring($contents);
                if ($image === false) {
                    $fail((string) __('validation.image'));
                }
            },
        ];
    }
}
