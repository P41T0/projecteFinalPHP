<?php

namespace App\Http\Controllers;

use App\Http\Requests\InventoryRequest;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StoreController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $botiga = Store::All();

        return view('stores.select', ['botigues' => $botiga]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): void {}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): void {}

    /**
     * Display the specified resource.
     */
    public function show(Store $botiga): void {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Store $botiga): View
    {
        $this->authorizeAdmin();

        return View(
            'stores.edit',

            ['botiga' => $botiga]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(InventoryRequest $request, Store $botiga): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{productes: array<array-key, int|string>} $validated */
        $validated = $request->validated();
        $productes = $validated['productes'];

        $producteIds = array_keys($productes);
        $attachedIds = $botiga->productes()
            ->whereIn('products.id', $producteIds)
            ->pluck('products.id')
            ->all();

        // Inventory can only be changed for products already associated with this store.
        if (count($attachedIds) !== count($productes)) {
            throw ValidationException::withMessages([
                'productes' => __('admin.invalid_store_products'),
            ]);
        }

        foreach ($productes as $producteId => $quantitat) {
            $botiga->productes()->updateExistingPivot($producteId, ['quantity' => (int) $quantitat]);
        }

        return redirect()->route('botigues.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Store $botiga): void
    {
        $this->authorizeAdmin();
    }
}
