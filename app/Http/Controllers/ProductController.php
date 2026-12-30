<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Models\Section;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Session;
use RuntimeException;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $product = Product::all();

        return view('products.select', ['productes' => $product]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorizeAdmin();

        return view('products.create', ['seccions' => Section::all()]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProductRequest $request): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{nom: string, nomEs: string, nomEn: string, descripcio: string, descripcioEs: string, descripcioEn: string, imatge?: UploadedFile|null, preu: int|float|string, seccio: string} $validated */
        $validated = $request->validated();
        $product = new Product;
        $product->name_ca = $validated['nom'];
        $product->name_es = $validated['nomEs'];
        $product->name_en = $validated['nomEn'];
        $product->description_ca = $validated['descripcio'];
        $product->description_es = $validated['descripcioEs'];
        $product->description_en = $validated['descripcioEn'];
        $product->section_id = $validated['seccio'];
        $image = $validated['imatge'] ?? null;
        if ($image instanceof UploadedFile) {
            $product->image = $this->storeImage($image);
        }
        $product->price = (float) $validated['preu'];
        $product->is_visible = false;
        $product->save();
        // New products remain hidden and start with zero stock in every store.
        $botigues = Store::all();
        foreach ($botigues as $botiga) {
            $product->stores()->attach($botiga->id, ['quantity' => 0]);
        }

        $product->save();

        Session::flash('message', __('admin.product_saved'));

        return redirect()->route('products.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): void {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product): View
    {
        $this->authorizeAdmin();

        return View(
            'products.edit',
            ['producte' => $product, 'seccions' => Section::all()]
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{nom: string, nomEs: string, nomEn: string, descripcio: string, descripcioEs: string, descripcioEn: string, imatge?: UploadedFile|null, preu: int|float|string, seccio: string} $validated */
        $validated = $request->validated();

        $product->name_ca = $validated['nom'];
        $product->name_es = $validated['nomEs'];
        $product->name_en = $validated['nomEn'];
        $product->description_ca = $validated['descripcio'];
        $product->description_es = $validated['descripcioEs'];
        $product->description_en = $validated['descripcioEn'];
        $product->section_id = $validated['seccio'];
        $image = $validated['imatge'] ?? null;
        if ($image instanceof UploadedFile) {
            $product->image = $this->storeImage($image);
        }
        $product->price = (float) $validated['preu'];
        $product->is_visible = $request->boolean('mostraProd');
        $product->save();
        Session::flash('message', __('admin.product_saved'));

        return redirect()->route('products.index');
    }

    private function storeImage(UploadedFile $image): string
    {
        // Store the original upload unchanged; validation does not re-encode or sanitize it.
        $path = $image->store('', 'public');

        if ($path === false) {
            throw new RuntimeException('Unable to store the product image.');
        }

        return $path;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): void
    {
        $this->authorizeAdmin();
    }
}
