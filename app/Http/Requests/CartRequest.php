<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class CartRequest extends FormRequest
{
    // Prevent users from modifying another user's order.
    public function authorize(): bool
    {
        $order = $this->route('order');

        return $order instanceof Order && $order->user_id === $this->user()?->getAuthIdentifier();
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $order = $this->route('order');

        // A closed order is redirected to its summary, so its input is ignored.
        if (! $order instanceof Order || $order->is_open != 1) {
            return [];
        }

        return [
            'products' => ['required', 'array', 'min:1'],
            'products.*' => ['required', 'integer', 'min:0', 'max:10'],
            'store_id' => ['required', 'uuid', 'exists:stores,id'],
        ];
    }
}
