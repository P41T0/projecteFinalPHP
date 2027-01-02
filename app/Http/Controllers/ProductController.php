<?php

namespace App\Http\Controllers;

use App\Actions\Products\ProductImageManager;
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

        /** @var array{name_ca: string, name_es: string, name_en: string, description_ca: string, description_es: string, description_en: string, images?: array<int, UploadedFile>|null, price: numeric-string|int|float, section_id: string} $validated */
        $validated = $request->validated();
        $product = new Product;
        $product->name_ca = $validated['name_ca'];
        $product->name_es = $validated['name_es'];
        $product->name_en = $validated['name_en'];
        $product->description_ca = $validated['description_ca'];
        $product->description_es = $validated['description_es'];
        $product->description_en = $validated['description_en'];
        $product->section_id = $validated['section_id'];
        $product->price = $this->normalizePrice($validated['price']);
        $product->is_visible = false;
        $this->saveProduct($product, array_values($validated['images'] ?? []), true);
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

        /** @var array{name_ca: string, name_es: string, name_en: string, description_ca: string, description_es: string, description_en: string, images?: array<int, UploadedFile>|null, remove_images?: array<int, string>|null, image_positions?: array<string, int|string>|null, price: numeric-string|int|float, section_id: string} $validated */
        $validated = $request->validated();

        $product->name_ca = $validated['name_ca'];
        $product->name_es = $validated['name_es'];
        $product->name_en = $validated['name_en'];
        $product->description_ca = $validated['description_ca'];
        $product->description_es = $validated['description_es'];
        $product->description_en = $validated['description_en'];
        $product->section_id = $validated['section_id'];
        $product->price = $this->normalizePrice($validated['price']);
        $product->is_visible = $request->boolean('is_visible');
        $this->saveProduct(
            $product,
            array_values($validated['images'] ?? []),
            false,
            array_values($validated['remove_images'] ?? []),
            array_map(intval(...), $validated['image_positions'] ?? []),
        );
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

    /**
     * @param  list<UploadedFile>  $images
     * @param  list<string>  $removeIds
     * @param  array<string, int>  $positions
     */
    private function saveProduct(Product $product, array $images, bool $attachStores, array $removeIds = [], array $positions = []): void
    {
        $attributes = array_intersect_key($product->getAttributes(), array_flip([
            'name_ca', 'name_es', 'name_en', 'description_ca', 'description_es', 'description_en',
            'section_id', 'price', 'is_visible',
        ]));

        $paths = [];
        $obsoleteFiles = [];
        $saved = false;
        try {
            foreach ($images as $image) {
                $paths[] = $this->storeImage($image);
            }

            $obsoleteFiles = DB::transaction(function () use ($product, $attributes, $paths, $attachStores, $removeIds, $positions): array {
                $product = $attachStores
                    ? new Product
                    : Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
                $product->fill($attributes);
                $section = Section::query()->whereKey($product->section_id)->lockForUpdate()->firstOrFail();
                $product->save();
                $obsoleteFiles = ProductImageManager::sync($product, $paths, $removeIds, $positions);

                if ($attachStores) {
                    foreach (Store::all() as $store) {
                        $product->stores()->attach($store->id, ['quantity' => 0]);
                    }
                } elseif (! $product->is_visible || ! $section->is_visible) {
                    HiddenCartProducts::removeProduct($product);
                }

                return $obsoleteFiles;
            }, 3);
            $saved = true;
        } finally {
            if (! $saved && $paths !== [] && ! Storage::disk('public')->delete($paths)) {
                Log::error('Unable to remove product images after a failed save.', ['paths' => $paths]);
            }
        }

        if ($obsoleteFiles !== [] && ! Storage::disk('public')->delete($obsoleteFiles)) {
            Log::warning('Unable to remove deleted product images.', ['paths' => $obsoleteFiles]);
        }

        $scan = is_string(config('integrations.clamav.host')) && config('integrations.clamav.host') !== '';
        foreach ($paths as $path) {
            if ($scan) {
                dispatch(new ScanUploadedImage($path));
            }
            dispatch(new GenerateProductImageVariant($path));
        }
    }
}
