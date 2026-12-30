<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function afegir(Product $producte): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        // Hidden products and sections cannot be ordered, even with a handcrafted request.
        abort_unless($producte->is_visible && $producte->seccio?->is_visible, 404);

        // Reuse the authenticated user's open order, or create one if it does not exist.
        $comanda = $user->comandes()->where('is_open', true)->first();
        if (! $comanda) {
            $comanda = new Order;

            $comanda->user_id = $user->id;
            // Use the first store alphabetically by population as the default pickup location.
            $comanda->store_id = Store::query()->orderBy('town')->firstOrFail()->id;
            $comanda->save();
        }
        $liniaComanda = $comanda->productes()->where('product_id', $producte->id)->first();

        // Adding an already-listed product leaves its existing quantity unchanged.
        $novaQuantitat = 1;

        if (! $liniaComanda) {
            // A new product starts in the order with quantity one.
            $comanda->productes()->attach($producte->id, ['quantity' => $novaQuantitat]);
        }

        return redirect()->route('cistella.show');
    }

    public function confirmar(Order $comanda): RedirectResponse
    {
        // Orders are private: a logged-in user can only confirm their own order.
        abort_unless($comanda->user_id === Auth::id(), 403);

        // A closed order is already confirmed and must not be changed again.
        if ($comanda->is_open != 1) {
            return redirect()->route('comandes.show', $comanda->id);
        }

        if ($comanda->productes->isEmpty()) {
            return redirect()->route('cistella.show');
        }

        // Closing the order represents the confirmation of the purchase.
        $comanda->is_open = false;
        $comanda->save();

        return redirect()->route('comandes.show', $comanda->id)->with('confirmed', true);
    }

    public function canviQuantitat(CartRequest $request, Order $comanda): RedirectResponse
    {
        // Prevent users from modifying another user's order.
        abort_unless($comanda->user_id === Auth::id(), 403);

        if ($comanda->is_open == 1) {
            /** @var array{productes: array<array-key, int|string>, botiga: string} $validated */
            $validated = $request->validated();
            $productes = $validated['productes'];

            $producteIds = array_keys($productes);
            $attachedIds = $comanda->productes()
                ->whereIn('products.id', $producteIds)
                ->pluck('products.id')
                ->all();

            // Reject submitted products that are not actually lines of this order.
            if (count($attachedIds) !== count($productes)) {
                throw ValidationException::withMessages([
                    'productes' => __('cart.invalid_products'),
                ]);
            }

            foreach ($productes as $producteId => $quantitat) {
                $quantitat = (int) $quantitat;
                if ($quantitat === 0) {
                    // Quantity zero removes the product from the pivot table.
                    $comanda->productes()->detach($producteId);
                } else {
                    // Update only the quantity stored in order_lines.
                    $comanda->productes()->updateExistingPivot($producteId, ['quantity' => $quantitat]);
                }
            }
            $comanda->store_id = $validated['botiga'];
            $comanda->save();

            if ($comanda->productes->isEmpty()) {
                return redirect()->route('inici');
            }

            return redirect()->route('cistella.show');
        } else {
            return redirect()->route('comandes.show', $comanda->id);
        }
    }

    /**
     * Show the open order without creating or changing it.
     */
    public function index(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $comanda = $user->comandes()->where('is_open', true)->first();
        // Count distinct product lines; quantities contribute only to the price total.
        $preuTotal = 0;
        $numProds = 0;
        foreach ($comanda->productes ?? [] as $prods) {
            $preuTotal += $prods->price * $prods->pivot->quantity;
            $numProds++;
        }

        return view('orders.cart', ['numProductes' => $numProds, 'comanda' => $comanda, 'preuTotal' => $preuTotal, 'botigues' => Store::all()]);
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
     * Show a confirmed order. Open orders are sent back to the cart.
     */
    public function show(Order $comanda): View|RedirectResponse
    {
        abort_unless($comanda->user_id === Auth::id(), 403);

        if ($comanda->is_open == 1) {
            return redirect()->route('cistella.show');
        }

        $preuTotal = 0;
        foreach ($comanda->productes as $prods) {
            $preuTotal += $prods->price * $prods->pivot->quantity;
        }
        // State 2 announces a fresh confirmation; state 0 is a later visit.
        $missatge = session('confirmed') ? 2 : 0;
        $botiga = Store::findOrFail($comanda->store_id)->town;

        return view('orders.confirmation', compact('comanda', 'missatge', 'preuTotal', 'botiga'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Order $comanda): void {}

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $comanda): void {}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $comanda): void {}
}
