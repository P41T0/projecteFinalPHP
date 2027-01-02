<?php

namespace App\Livewire\Storefront;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;

class CartCount extends Component
{
    #[On('cart-updated')]
    public function refreshCount(): void {}

    public function render(): View
    {
        $userId = Auth::id();
        $count = $userId === null ? 0 : DB::table('order_lines')
            ->whereIn('order_id', fn (Builder $query) => $query->select('id')->from('orders')
                ->where('user_id', $userId)
                ->where('is_open', true))
            ->count();

        return view('livewire.storefront.cart-count', ['count' => $count]);
    }
}
