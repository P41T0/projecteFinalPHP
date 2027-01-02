<x-layouts::app>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight dark:text-zinc-100">
            {{ __('storefront.home') }}
        </h2>
    </x-slot>

    <div class="w-fit mx-auto sm:px-6 lg:px-8">
        <div class="p-6 text-gray-900 dark:text-zinc-100">
            @forelse ($sections as $section)
                @if ($section['is_visible'])
                    <div class="m-2 rounded-md border border-green-600 bg-green-500 p-2 dark:border-green-800 dark:bg-zinc-900">
                        <h2 class="text-center font-bold text-2xl">{{ \App\Support\LocalizedCatalogText::name($section) }}</h2>
                        <p class="text-center m-2">{{ \App\Support\LocalizedCatalogText::description($section) }}</p>
                        <div class="flex flex-wrap text-center max-w-64 justify-center">
                            @foreach ($section['products'] as $product)
                                @if ($product['is_visible'])
                                    <div class="m-2 max-w-72 rounded-md border border-green-300 bg-green-100 p-2 dark:border-zinc-700 dark:bg-zinc-800">
                                        <img class="mb-3 h-40 w-full object-contain"
                                            src="{{ $product['image_url'] ?? \App\Support\ProductImageUrl::forProduct($product) }}"
                                            alt="{{ \App\Support\LocalizedCatalogText::name($product) }}"
                                            width="288"
                                            height="160"
                                            loading="lazy"
                                            decoding="async">
                                        <p class="font-semibold text-lg">{{ \App\Support\LocalizedCatalogText::name($product) }}</p>

                                       
                                        <p>{{ $product['price'] }}€</p>
                                        <p class="m-2">
                                        <a class="m-4 rounded-sm bg-green-300 p-2 text-center hover:bg-green-400 dark:bg-green-900 dark:text-green-100 dark:hover:bg-green-800"
                                            href="{{ route('catalog.product', $product['id']) }}">{{ __('storefront.buy') }}</a></p>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            @empty
                {{ __('storefront.no_sections') }}
            @endforelse
        </div>
    </div>
    </div>
</x-layouts::app>
