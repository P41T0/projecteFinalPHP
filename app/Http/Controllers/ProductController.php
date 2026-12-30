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

        return view('products.select', ['products' => $product]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorizeAdmin();

        return view('products.create', ['sections' => Section::all()]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProductRequest $request): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{name_ca: string, name_es: string, name_en: string, description_ca: string, description_es: string, description_en: string, image?: UploadedFile|null, price: int|float|string, section_id: string} $validated */
        $validated = $request->validated();
        $product = new Product;
        $product->name_ca = $validated['name_ca'];
        $product->name_es = $validated['name_es'];
        $product->name_en = $validated['name_en'];
        $product->description_ca = $validated['description_ca'];
        $product->description_es = $validated['description_es'];
        $product->description_en = $validated['description_en'];
        $product->section_id = $validated['section_id'];
        $image = $validated['image'] ?? null;
        if ($image instanceof UploadedFile) {
            $product->image = $this->storeImage($image);
        }
        $product->price = (float) $validated['price'];
        $product->is_visible = false;
        $product->save();
        // New products remain hidden and start with zero stock in every store.
        $stores = Store::all();
        foreach ($stores as $store) {
            $product->stores()->attach($store->id, ['quantity' => 0]);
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
            ['product' => $product, 'sections' => Section::all()]
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{name_ca: string, name_es: string, name_en: string, description_ca: string, description_es: string, description_en: string, image?: UploadedFile|null, price: int|float|string, section_id: string} $validated */
        $validated = $request->validated();

        $product->name_ca = $validated['name_ca'];
        $product->name_es = $validated['name_es'];
        $product->name_en = $validated['name_en'];
        $product->description_ca = $validated['description_ca'];
        $product->description_es = $validated['description_es'];
        $product->description_en = $validated['description_en'];
        $product->section_id = $validated['section_id'];
        $image = $validated['image'] ?? null;
        if ($image instanceof UploadedFile) {
            $product->image = $this->storeImage($image);
        }
        $product->price = (float) $validated['price'];
        $product->is_visible = $request->boolean('is_visible');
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
