<?php

namespace App\Livewire\Admin;

use App\Actions\Products\ProductImageManager;
use App\Actions\Products\SaveProduct;
use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Section;
use App\Support\CatalogRules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

class ProductForm extends Component
{
    use AuthorizesAdmin;
    use WithFileUploads;

    #[Locked]
    public ?string $productId = null;

    // Text fields are untyped so that a malformed payload reaches validation instead of failing on assignment.
    public mixed $name_ca = '';

    public mixed $name_es = '';

    public mixed $name_en = '';

    public mixed $description_ca = '';

    public mixed $description_es = '';

    public mixed $description_en = '';

    public mixed $price = '';

    public mixed $section_id = '';

    public bool $is_visible = false;

    /** @var array<int, UploadedFile> */
    public array $images = [];

    /** @var array<int, string> */
    public array $remove_images = [];

    /** @var array<string, int|string> */
    public array $image_positions = [];

    public function mount(?Product $product = null): void
    {
        if ($product === null || ! $product->exists) {
            $this->section_id = Section::query()->orderBy('name_'.app()->getLocale())->value('id') ?? '';

            return;
        }

        $this->productId = (string) $product->id;
        $this->fill($product->only([
            'name_ca', 'name_es', 'name_en', 'description_ca', 'description_es', 'description_en', 'section_id',
        ]));
        $this->price = $product->price;
        $this->is_visible = (bool) $product->is_visible;

        foreach ($product->images as $index => $image) {
            $this->image_positions[(string) $image->id] = $index + 1;
        }
    }

    public function updatedImages(): void
    {
        $this->validate($this->uploadRules());
    }

    public function removeUpload(int $index): void
    {
        unset($this->images[$index]);
        $this->images = array_values($this->images);
        $this->resetErrorBag();
    }

    public function move(string $imageId, int $step): void
    {
        $ids = $this->orderedImageIds();
        $from = array_search($imageId, $ids, true);
        if ($from === false) {
            return;
        }

        $to = max(0, min(count($ids) - 1, $from + $step));
        array_splice($ids, $from, 1);
        array_splice($ids, $to, 0, [$imageId]);
        $this->applyOrder($ids);
    }

    public function makeMain(string $imageId): void
    {
        $this->move($imageId, -ProductImageManager::MAX_PER_PRODUCT);
    }

    public function toggleRemove(string $imageId): void
    {
        $this->remove_images = in_array($imageId, $this->remove_images, true)
            ? array_values(array_diff($this->remove_images, [$imageId]))
            : [...array_values($this->remove_images), $imageId];
    }

    public function save(): void
    {
        /** @var array{name_ca: string, name_es: string, name_en: string, description_ca: string, description_es: string, description_en: string, price: numeric-string|int|float, section_id: string, images?: array<int, UploadedFile>, remove_images?: array<int, string>, image_positions?: array<string, int|string>} $validated */
        $validated = $this->validate([
            ...CatalogRules::translations(),
            ...$this->uploadRules(),
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => [
                'uuid',
                'distinct',
                Rule::exists('product_images', 'id')->where('product_id', $this->productId ?? ''),
            ],
            'image_positions' => ['nullable', 'array'],
            'image_positions.*' => ['integer', 'between:1,99'],
            'price' => ['required', 'numeric', 'gte:0', 'lte:1000000', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'section_id' => 'required|uuid|exists:sections,id',
        ]);

        /** @var numeric-string $price */
        $price = (string) $validated['price'];

        SaveProduct::handle(
            $this->productId,
            [
                'name_ca' => $validated['name_ca'],
                'name_es' => $validated['name_es'],
                'name_en' => $validated['name_en'],
                'description_ca' => $validated['description_ca'],
                'description_es' => $validated['description_es'],
                'description_en' => $validated['description_en'],
                'section_id' => $validated['section_id'],
                'price' => bcadd($price, '0', 2),
                // New products stay hidden until an administrator publishes them.
                'is_visible' => $this->productId !== null && $this->is_visible,
            ],
            array_values($validated['images'] ?? []),
            array_values($validated['remove_images'] ?? []),
            array_map(intval(...), $validated['image_positions'] ?? []),
        );

        Session::flash('message', __('admin.product_saved'));
        $this->redirectRoute('products.index', navigate: true);
    }

    public function render(): View
    {
        $gallery = [];
        if ($this->productId !== null) {
            $images = ProductImage::query()->where('product_id', $this->productId)->get()->keyBy('id');
            foreach ($this->orderedImageIds() as $id) {
                if ($images->has($id)) {
                    $gallery[] = $images[$id];
                }
            }
        }

        return view('livewire.admin.product-form', [
            'sections' => Section::query()->orderBy('name_'.app()->getLocale())->get(),
            'gallery' => $gallery,
            'maxImages' => ProductImageManager::MAX_PER_PRODUCT,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function uploadRules(): array
    {
        return [
            'images' => ['nullable', 'array', 'max:'.ProductImageManager::MAX_PER_PRODUCT],
            'images.*' => CatalogRules::productImage(),
        ];
    }

    /**
     * @return list<string>
     */
    private function orderedImageIds(): array
    {
        $positions = array_map(intval(...), $this->image_positions);
        asort($positions);

        return array_map(strval(...), array_keys($positions));
    }

    /**
     * @param  array<int, string>  $ids
     */
    private function applyOrder(array $ids): void
    {
        $this->image_positions = [];
        foreach (array_values($ids) as $index => $id) {
            $this->image_positions[$id] = $index + 1;
        }
    }
}
