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
            'productes' => ['required', 'array', 'min:1'],
            'productes.*' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
