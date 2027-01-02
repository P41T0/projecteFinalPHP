<?php

namespace App\Http\Controllers;

use App\Http\Requests\InventoryRequest;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class StoreController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $store = Store::query()->orderBy('town')->paginate(30);

        return view('stores.select', ['stores' => $store]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Store $store): View
    {
        $this->authorizeAdmin();

        return View(
            'stores.edit',

            ['store' => $store]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(InventoryRequest $request, Store $store): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{products: array<array-key, int|string>} $validated */
        $validated = $request->validated();
        $products = $validated['products'];

        $productIds = array_keys($products);
        $attachedIds = $store->products()
            ->whereIn('products.id', $productIds)
            ->pluck('products.id')
            ->all();

        // Inventory can only be changed for products already associated with this store.
        if (count($attachedIds) !== count($products)) {
            throw ValidationException::withMessages([
                'products' => __('admin.invalid_store_products'),
            ]);
        }

        foreach ($products as $productId => $quantity) {
            $store->products()->updateExistingPivot($productId, ['quantity' => (int) $quantity]);
        }

        return redirect()->route('stores.index');
    }
}
