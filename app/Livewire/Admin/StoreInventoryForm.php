<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreInventory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class StoreInventoryForm extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    private const int PER_PAGE = 30;

    #[Locked]
    public string $storeId = '';

    public string $search = '';

    /**
     * Quantity fields by product id.
     *
     * @var array<array-key, mixed>
     */
    public array $products = [];

    /**
     * Stock that was shown when each field was loaded, used to save only edited fields.
     *
     * @var array<array-key, int>
     */
    #[Locked]
    public array $original = [];

    public function mount(Store $store): void
    {
        $this->storeId = (string) $store->id;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function save(): void
    {
        /** @var array{products: array<string, int|string>} $validated */
        $validated = $this->validate([
            'products' => 'required|array|min:1',
            'products.*' => 'required|integer|min:0|max:1000000',
        ]);
        $quantities = $validated['products'];
        $store = Store::query()->findOrFail($this->storeId);

        // Inventory can only be changed for products already associated with this store.
        $attached = $store->products()->whereIn('products.id', array_keys($quantities))->count();
        if ($attached !== count($quantities)) {
            throw ValidationException::withMessages([
                'products' => __('admin.invalid_store_products'),
            ]);
        }

        // Unchanged fields are skipped so that stock deducted by orders confirmed meanwhile is kept.
        $changed = array_filter(
            $quantities,
            fn (int|string $quantity, string $productId): bool => (int) $quantity !== ($this->original[$productId] ?? null),
            ARRAY_FILTER_USE_BOTH,
        );

        DB::transaction(function () use ($store, $changed): void {
            foreach ($changed as $productId => $quantity) {
                $store->products()->updateExistingPivot($productId, ['quantity' => (int) $quantity]);
            }
        }, 3);

        $this->reset('products', 'original');
        $this->dispatch('toast', message: trans_choice('admin.stock_saved', count($changed)), variant: 'success');
    }

    public function discard(): void
    {
        $this->reset('products', 'original');
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $store = Store::query()->findOrFail($this->storeId);
        $name = 'name_'.app()->getLocale();
        $search = trim($this->search);

        $page = $store->products()
            ->when($search !== '', fn ($query) => $query->whereLike("products.{$name}", '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy("products.{$name}")->orderBy('products.id')
            ->paginate(self::PER_PAGE);

        $this->syncFields($page->items());

        return view('livewire.admin.store-inventory-form', [
            'store' => $store,
            'page' => $page,
            'pending' => count(array_filter(array_keys($this->products), $this->isEdited(...))),
        ]);
    }

    /**
     * Keep edited fields, and load the current stock for the untouched ones on this page.
     *
     * @param  array<int, Product>  $items
     */
    private function syncFields(array $items): void
    {
        // Fields for unknown products count as edited, so that saving still rejects them.
        $products = array_filter($this->products, $this->isEdited(...), ARRAY_FILTER_USE_KEY);
        $original = array_intersect_key($this->original, $products);

        foreach ($items as $product) {
            $id = (string) $product->id;
            if (array_key_exists($id, $products)) {
                continue;
            }

            /** @var StoreInventory $inventory */
            $inventory = $product->pivot;
            $quantity = (int) $inventory->quantity;
            $products[$id] = $quantity;
            $original[$id] = $quantity;
        }

        $this->products = $products;
        $this->original = $original;
    }

    private function isEdited(string $productId): bool
    {
        $value = $this->products[$productId] ?? null;

        return ! is_numeric($value) || (int) $value !== ($this->original[$productId] ?? null);
    }
}
