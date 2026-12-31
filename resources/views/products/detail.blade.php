<x-layouts::app>
    <div class="mx-auto my-12 max-w-4xl justify-center rounded-2xl border border-green-200 bg-white p-6 text-center shadow-sm sm:p-8 dark:border-zinc-800 dark:bg-zinc-900">
        @if (App::getLocale() == 'ca')
            <h2 class="text-3xl text-center font-extrabold">{{ $product->name_ca }}</h2>
        @elseif(App::getLocale() == 'es')
            <h2 class="text-3xl text-center font-extrabold">{{ $product->name_es }}</h2>
        @elseif(App::getLocale() == 'en')
            <h2 class="text-3xl text-center font-extrabold">{{ $product->name_en }}</h2>
        @endif
        @if (App::getLocale() == 'ca')
            <p>{{ $product->description_ca }}</p>
        @elseif(App::getLocale() == 'es')
            <p>{{ $product->description_es }}</p>
        @elseif(App::getLocale() == 'en')
            <p>{{ $product->description_en }}</p>
        @endif
        <div class="flex justify-center">
            <img class="h-auto w-full max-w-xl"
                src="{{ $product->image && Storage::disk('public')->exists($product->image) ? Storage::disk('public')->url($product->image) : asset('images/product-placeholder.svg') }}"
                alt="{{ $product->name_ca }}">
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
