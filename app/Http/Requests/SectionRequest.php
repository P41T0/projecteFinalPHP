<?php

namespace App\Http\Requests;

class SectionRequest extends AdminRequest
{
    /**
     * @return array<string, string>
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
        ];
    }
}
