@php($visibleSections = array_filter($sections, fn (array $section): bool => (bool) $section['is_visible']))

<x-layouts::app>
    <x-page-header :title="__('storefront.catalog')" />

    @if ($visibleSections !== [])
        <nav class="sticky top-14 z-10 -mx-6 mb-6 overflow-x-auto bg-green-50/95 px-6 py-2 backdrop-blur lg:top-0 dark:bg-zinc-950/95"
            aria-label="{{ __('storefront.sections_navigation') }}">
            <ul class="flex w-max gap-2">
                @foreach ($visibleSections as $section)
                    <li>
                        <a href="#section-{{ $section['id'] }}"
                            class="block rounded-full border border-green-300 bg-white px-4 py-1.5 text-sm font-medium whitespace-nowrap hover:bg-green-100 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:bg-zinc-800">
                            {{ \App\Support\LocalizedCatalogText::name($section) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif

    <div class="space-y-10">
        @forelse ($visibleSections as $section)
            <section id="section-{{ $section['id'] }}" class="scroll-mt-28 lg:scroll-mt-16" aria-labelledby="section-title-{{ $section['id'] }}">
                <h2 id="section-title-{{ $section['id'] }}" class="text-xl font-bold sm:text-2xl">{{ \App\Support\LocalizedCatalogText::name($section) }}</h2>
                <p class="mt-1 mb-4 text-sm text-zinc-600 dark:text-zinc-400">{{ \App\Support\LocalizedCatalogText::description($section) }}</p>
                <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5">
                    @foreach ($section['products'] as $product)
                        @if ($product['is_visible'])
                            <li>
                                <x-product-card
                                    :name="\App\Support\LocalizedCatalogText::name($product)"
                                    :price="$product['price']"
                                    :image="$product['image_url'] ?? \App\Support\ProductImageUrl::forProduct($product)"
                                    :href="route('catalog.product', $product['id'])" />
                            </li>
                        @endif
                    @endforeach
                </ul>
            </section>
        @empty
            <x-empty-state :message="__('storefront.no_sections')" />
        @endforelse
    </div>
</x-layouts::app>
