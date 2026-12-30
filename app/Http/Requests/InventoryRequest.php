<?php

namespace App\Http\Requests;

class InventoryRequest extends AdminRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'products' => ['required', 'array', 'min:1'],
            'products.*' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
