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
        $producte = Product::all();

        return view('products.select', ['productes' => $producte]);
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
        $producte = new Product;
        $producte->name_ca = $validated['nom'];
        $producte->name_es = $validated['nomEs'];
        $producte->name_en = $validated['nomEn'];
        $producte->description_ca = $validated['descripcio'];
        $producte->description_es = $validated['descripcioEs'];
        $producte->description_en = $validated['descripcioEn'];
        $producte->section_id = $validated['seccio'];
        $image = $validated['imatge'] ?? null;
        if ($image instanceof UploadedFile) {
            $producte->image = $this->storeImage($image);
        }
        $producte->price = (float) $validated['preu'];
        $producte->is_visible = false;
        $producte->save();
        // New products remain hidden and start with zero stock in every store.
        $botigues = Store::all();
        foreach ($botigues as $botiga) {
            $producte->botiga()->attach($botiga->id, ['quantity' => 0]);
        }

        $producte->save();

        Session::flash('message', __('admin.product_saved'));

        return redirect()->route('productes.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $producte): void {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $producte): View
    {
        $this->authorizeAdmin();

        return View(
            'products.edit',
            ['producte' => $producte, 'seccions' => Section::all()]
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProductRequest $request, Product $producte): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{nom: string, nomEs: string, nomEn: string, descripcio: string, descripcioEs: string, descripcioEn: string, imatge?: UploadedFile|null, preu: int|float|string, seccio: string} $validated */
        $validated = $request->validated();

        $producte->name_ca = $validated['nom'];
        $producte->name_es = $validated['nomEs'];
        $producte->name_en = $validated['nomEn'];
        $producte->description_ca = $validated['descripcio'];
        $producte->description_es = $validated['descripcioEs'];
        $producte->description_en = $validated['descripcioEn'];
        $producte->section_id = $validated['seccio'];
        $image = $validated['imatge'] ?? null;
        if ($image instanceof UploadedFile) {
            $producte->image = $this->storeImage($image);
        }
        $producte->price = (float) $validated['preu'];
        $producte->is_visible = $request->boolean('mostraProd');
        $producte->save();
        Session::flash('message', __('admin.product_saved'));

        return redirect()->route('productes.index');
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
    public function destroy(Product $producte): void
    {
        $this->authorizeAdmin();
    }
}
