<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Jobs\GenerateProductImageVariant;
use App\Jobs\ScanUploadedImage;
use App\Models\Product;
use App\Models\Section;
use App\Models\Store;
use App\Support\HiddenCartProducts;
use App\Support\StorefrontCatalogCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use LogicException;
use RuntimeException;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $product = Product::query()->orderBy('name_en')->paginate(30);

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

        /** @var array{name_ca: string, name_es: string, name_en: string, description_ca: string, description_es: string, description_en: string, image?: UploadedFile|null, price: numeric-string|int|float, section_id: string} $validated */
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
        $product->price = $this->normalizePrice($validated['price']);
        $product->is_visible = false;
        $this->saveProduct($product, $image, true);
        StorefrontCatalogCache::invalidate();

        Session::flash('message', __('admin.product_saved'));

        return redirect()->route('products.index');
    }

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

        /** @var array{name_ca: string, name_es: string, name_en: string, description_ca: string, description_es: string, description_en: string, image?: UploadedFile|null, price: numeric-string|int|float, section_id: string} $validated */
        $validated = $request->validated();

        $product->name_ca = $validated['name_ca'];
        $product->name_es = $validated['name_es'];
        $product->name_en = $validated['name_en'];
        $product->description_ca = $validated['description_ca'];
        $product->description_es = $validated['description_es'];
        $product->description_en = $validated['description_en'];
        $product->section_id = $validated['section_id'];
        $image = $validated['image'] ?? null;
        $product->price = $this->normalizePrice($validated['price']);
        $product->is_visible = $request->boolean('is_visible');
        $this->saveProduct($product, $image, false);
        StorefrontCatalogCache::invalidate();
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

    /** @return numeric-string */
    private function normalizePrice(string|int|float $price): string
    {
        $price = (string) $price;
        if (! is_numeric($price)) {
            throw new LogicException('A validated product price must be numeric.');
        }

        return bcadd($price, '0', 2);
    }

    private function saveProduct(Product $product, ?UploadedFile $image, bool $attachStores): void
    {
        $path = $image ? $this->storeImage($image) : null;
        $previousPath = $attachStores ? null : $product->image;
        $attributes = array_intersect_key($product->getAttributes(), array_flip([
            'name_ca', 'name_es', 'name_en', 'description_ca', 'description_es', 'description_en',
            'section_id', 'price', 'is_visible',
        ]));

        $saved = false;
        try {
            DB::transaction(function () use ($product, $attributes, $path, $attachStores): void {
                $product = $attachStores
                    ? new Product
                    : Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
                $product->fill($attributes);
                if ($path !== null) {
                    $product->image = $path;
                }
                $section = Section::query()->whereKey($product->section_id)->lockForUpdate()->firstOrFail();
                $product->save();

                if ($attachStores) {
                    foreach (Store::all() as $store) {
                        $product->stores()->attach($store->id, ['quantity' => 0]);
                    }
                } elseif (! $product->is_visible || ! $section->is_visible) {
                    HiddenCartProducts::removeProduct($product);
                }
            }, 3);
            $saved = true;
        } finally {
            if (! $saved && $path !== null && ! Storage::disk('public')->delete($path)) {
                Log::error('Unable to remove a product image after a failed save.', ['path' => $path]);
            }
        }

        if ($path !== null && $previousPath !== null && $previousPath !== $path
            && ! Storage::disk('public')->delete($previousPath)) {
            Log::warning('Unable to remove the replaced product image.', ['path' => $previousPath]);
        }

        if ($path !== null && is_string(config('integrations.clamav.host')) && config('integrations.clamav.host') !== '') {
            dispatch(new ScanUploadedImage($path));
        }

        if ($path !== null) {
            dispatch(new GenerateProductImageVariant($path));
        }
    }
}
