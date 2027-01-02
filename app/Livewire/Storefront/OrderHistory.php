<?php

namespace App\Livewire\Storefront;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class OrderHistory extends Component
{
    use WithPagination;

    public function render(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $orders = $user->orders()->where('is_open', false)
            ->with(['store', 'products'])
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(15);

        return view('livewire.storefront.order-history', ['orders' => $orders]);
    }
}
