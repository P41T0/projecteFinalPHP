<x-layouts::app>
    <div class="mx-auto my-12 max-w-4xl justify-center rounded-2xl border border-green-200 bg-white p-6 text-center shadow-sm sm:p-8 dark:border-zinc-800 dark:bg-zinc-900">
        @if (App::getLocale() == 'ca')
            <h2 class="text-3xl text-center font-extrabold">{{ $producte->name_ca }}</h2>
        @elseif(App::getLocale() == 'es')
            <h2 class="text-3xl text-center font-extrabold">{{ $producte->name_es }}</h2>
        @elseif(App::getLocale() == 'en')
            <h2 class="text-3xl text-center font-extrabold">{{ $producte->name_en }}</h2>
        @endif
        @if (App::getLocale() == 'ca')
            <p>{{ $producte->description_ca }}</p>
        @elseif(App::getLocale() == 'es')
            <p>{{ $producte->description_es }}</p>
        @elseif(App::getLocale() == 'en')
            <p>{{ $producte->description_en }}</p>
        @endif
        <div class="flex justify-center">
            @if ($producte->image)
                <img class="max-w-xl" src="{{ Storage::disk('public')->url($producte->image) }}"
                    alt="{{ $producte->name_ca }}">
            @endif
        </div>

        <p>{{ __('storefront.price') }}: {{ $producte->price }}€</p>
        @if ($producte->is_visible && $producte->seccio->is_visible)
            <form class="m-4" method="POST" action="{{ route('cistella.afegir', $producte->id) }}">
                @csrf
                <button type="submit" class="cursor-pointer rounded-sm bg-green-700 p-2 text-center text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300">{{ __('storefront.add_to_cart') }}</button>
            </form>
        @else
            <p>{{ __('storefront.unavailable_to_order') }}</p>
        @endif
        <p>{{ __('storefront.available_stores') }}</p>
        <ul>
            @forelse ($producte->botiga as $botiga)
                @if ($botiga->pivot->quantity > 0)
                    <li>{{ $botiga->town }} --> {{ trans_choice('storefront.available_units', $botiga->pivot->quantity) }}</li>
                @elseif($botiga->pivot->quantity <= 0)
                    <li>{{ __('storefront.unavailable_at', ['store' => $botiga->town]) }}</li>
                @endif
            @empty
                <li>{{ __('storefront.no_stores') }}</li>
            @endforelse
        </ul>
    </div>
</x-layouts::app>
