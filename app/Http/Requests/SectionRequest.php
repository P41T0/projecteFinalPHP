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
            'nom' => 'required|string|max:100',
            'nomEs' => 'required|string|max:100',
            'nomEn' => 'required|string|max:100',
            'descripcio' => 'required|string|max:255',
            'descripcioEs' => 'required|string|max:255',
            'descripcioEn' => 'required|string|max:255',
        ];
    }
}
