<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Locked;
use Livewire\Component;

class StoreForm extends Component
{
    use AuthorizesAdmin;

    #[Locked]
    public ?string $storeId = null;

    public mixed $town = '';

    public mixed $address = '';

    public mixed $email = '';

    public mixed $phone = '';

    public function mount(?Store $store = null): void
    {
        if ($store === null || ! $store->exists) {
            return;
        }

        $this->storeId = (string) $store->id;
        $this->fill($store->only(['town', 'address', 'email', 'phone']));
    }

    public function save(): void
    {
        /** @var array{town: string, address: string, email: string, phone: string} $validated */
        $validated = $this->validate([
            'town' => 'required|string|max:100',
            'address' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+() .-]+$/'],
        ]);

        DB::transaction(function () use ($validated): void {
            $store = $this->storeId === null
                ? new Store
                : Store::query()->whereKey($this->storeId)->lockForUpdate()->firstOrFail();
            $store->forceFill($validated)->save();

            // Every product is listed in every store, so a new store starts with no stock of each.
            if ($this->storeId === null) {
                foreach (Product::query()->pluck('id')->chunk(500) as $productIds) {
                    $store->products()->attach($productIds->values()->all(), ['quantity' => 0]);
                }
            }
        }, 3);

        Session::flash('message', __('admin.store_saved'));
        $this->redirectRoute('stores.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.admin.store-form');
    }
}
