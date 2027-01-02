<?php

namespace App\Livewire\Storefront;

use App\Support\LocalizedCatalogText;
use App\Support\StorefrontCatalogCache;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Catalog extends Component
{
    use WithPagination;

    public const int PREVIEW_SIZE = 12;

    private const int PER_PAGE = 24;

    private const array SORTS = ['default', 'price_asc', 'price_desc', 'name'];

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $section = '';

    #[Url]
    public string $sort = 'default';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'section', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'section', 'sort');
        $this->resetPage();
    }

    public function render(): View
    {
        $sections = array_values(array_filter(
            StorefrontCatalogCache::get(),
            static fn (array $section): bool => (bool) $section['is_visible'],
        ));

        $filtering = trim($this->search) !== '' || $this->section !== '' || $this->sort !== 'default';

        return view('livewire.storefront.catalog', [
            'sections' => $sections,
            'filtering' => $filtering,
            'results' => $filtering ? $this->results($sections) : null,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function results(array $sections): LengthAwarePaginator
    {
        $needle = $this->normalize(trim($this->search));
        $products = [];
        foreach ($sections as $section) {
            if ($this->section !== '' && $section['id'] !== $this->section) {
                continue;
            }

            /** @var array<int, array<string, mixed>> $sectionProducts */
            $sectionProducts = $section['products'];
            foreach ($sectionProducts as $product) {
                if (! $product['is_visible']) {
                    continue;
                }

                $text = LocalizedCatalogText::name($product).' '.LocalizedCatalogText::description($product);
                if ($needle === '' || str_contains($this->normalize($text), $needle)) {
                    $products[] = $product;
                }
            }
        }

        $sort = in_array($this->sort, self::SORTS, true) ? $this->sort : 'default';
        if ($sort !== 'default') {
            usort($products, fn (array $a, array $b): int => match ($sort) {
                'price_asc' => $this->price($a) <=> $this->price($b),
                'price_desc' => $this->price($b) <=> $this->price($a),
                default => $this->normalize(LocalizedCatalogText::name($a)) <=> $this->normalize(LocalizedCatalogText::name($b)),
            });
        }

        $total = count($products);
        $requested = $this->getPage();
        $page = max(1, min(is_numeric($requested) ? (int) $requested : 1, (int) ceil($total / self::PER_PAGE)));

        /** @var array<int, array<string, mixed>> $items */
        $items = array_slice($products, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

        return new LengthAwarePaginator(
            $items,
            $total,
            self::PER_PAGE,
            $page,
        );
    }

    private function normalize(string $text): string
    {
        return mb_strtolower(Str::ascii($text));
    }

    /**
     * @param  array<string, mixed>  $product
     */
    private function price(array $product): float
    {
        return is_numeric($product['price']) ? (float) $product['price'] : 0.0;
    }
}
