<x-layouts::app>
    <div class="mx-auto my-12 max-w-4xl justify-center rounded-2xl border border-green-200 bg-white p-6 text-center shadow-sm sm:p-8 dark:border-zinc-800 dark:bg-zinc-900">
        <h2 class="text-3xl text-center font-extrabold">{{ \App\Support\LocalizedCatalogText::name($product) }}</h2>
        <p>{{ \App\Support\LocalizedCatalogText::description($product) }}</p>
        <div class="flex justify-center">
            <img class="h-auto w-full max-w-xl"
                src="{{ \App\Support\ProductImageUrl::forProduct($product) }}"
                alt="{{ \App\Support\LocalizedCatalogText::name($product) }}"
                width="576"
                height="576"
                decoding="async">
        </div>

        <p>{{ __('storefront.price') }}: {{ $product->price }}€</p>
        @if ($product->is_visible && $product->section->is_visible)
            <form class="m-4" method="POST" action="{{ route('cart.add', $product->id) }}">
                @csrf
                <button type="submit" class="cursor-pointer rounded-sm bg-green-700 p-2 text-center text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300">{{ __('storefront.add_to_cart') }}</button>
            </form>
        @else
            <p>{{ __('storefront.unavailable_to_order') }}</p>
        @endif
        <p>{{ __('storefront.available_stores') }}</p>
        <ul>
            @forelse ($product->stores as $store)
                @if ($store->pivot->quantity > 0)
                    <li>{{ $store->town }} --> {{ trans_choice('storefront.available_units', $store->pivot->quantity) }}</li>
                @elseif($store->pivot->quantity <= 0)
                    <li>{{ __('storefront.unavailable_at', ['store' => $store->town]) }}</li>
                @endif
            @empty
                <li>{{ __('storefront.no_stores') }}</li>
            @endforelse
        </ul>
    </div>
</x-layouts::app>
