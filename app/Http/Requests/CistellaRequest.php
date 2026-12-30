<?php

namespace App\Http\Requests;

use App\Models\Comanda;
use Illuminate\Foundation\Http\FormRequest;

class CistellaRequest extends FormRequest
{
    // Prevent users from modifying another user's order.
    public function authorize(): bool
    {
        $comanda = $this->route('comanda');

        return $comanda instanceof Comanda && $comanda->usuari_id === $this->user()?->getAuthIdentifier();
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $comanda = $this->route('comanda');

        // A closed order is redirected to its summary, so its input is ignored.
        if (! $comanda instanceof Comanda || $comanda->oberta != 1) {
            return [];
        }

        return [
            'productes' => ['required', 'array', 'min:1'],
            'productes.*' => ['required', 'integer', 'min:0', 'max:10'],
            'botiga' => ['required', 'uuid', 'exists:botiga,id'],
        ];
    }
}
