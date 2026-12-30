<x-layouts::app>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight dark:text-zinc-100">
            {{ __('storefront.home') }}
        </h2>
    </x-slot>

    <div class="w-fit mx-auto sm:px-6 lg:px-8">
        <div class="p-6 text-gray-900 dark:text-zinc-100">
            @forelse ($seccions as $seccio)
                @if ($seccio->mostra_sec)
                    <div class="m-2 rounded-md border border-green-600 bg-green-500 p-2 dark:border-green-800 dark:bg-zinc-900">
                        @if (App::getLocale() == 'ca')
                            <h2 class="text-center font-bold text-2xl">{{ $seccio->nom }}</h2>
                        @elseif(App::getLocale() == 'es')
                            <h2 class="text-center font-bold text-2xl">{{ $seccio->nom_es }}</h2>
                        @elseif(App::getLocale() == 'en')
                            <h2 class="text-center font-bold text-2xl">{{ $seccio->nom_en }}</h2>
                        @endif

                        @if (App::getLocale() == 'ca')
                            <p class="text-center m-2">{{ $seccio->descripcio }}</p>
                        @elseif(App::getLocale() == 'es')
                            <p class="text-center m-2">{{ $seccio->descripcio_es }}</p>
                        @elseif(App::getLocale() == 'en')
                            <p class="text-center m-2">{{ $seccio->descripcio_en }}</p>
                        @endif
                        <div class="flex flex-wrap text-center max-w-64 justify-center">
                            @foreach ($seccio->productes as $producte)
                                @if ($producte->mostra_prod)
                                    <div class="m-2 max-w-72 rounded-md border border-green-300 bg-green-100 p-2 dark:border-zinc-700 dark:bg-zinc-800">
                                        @if (App::getLocale() == 'ca')
                                            <p class="font-semibold text-lg">{{ $producte->nom }}</p>
                                        @elseif(App::getLocale() == 'es')
                                            <p class="font-semibold text-lg">{{ $producte->nom_es }}</p>
                                        @elseif(App::getLocale() == 'en')
                                            <p class="font-semibold text-lg">{{ $producte->nom_en }}</p>
                                        @endif

                                       
                                        <p>{{ $producte->preu_unitari }}€</p>
                                        <p class="m-2">
                                        <a class="m-4 rounded-sm bg-green-300 p-2 text-center hover:bg-green-400 dark:bg-green-900 dark:text-green-100 dark:hover:bg-green-800"
                                            href="{{ route('cataleg.producte', $producte->id) }}">{{ __('storefront.buy') }}</a></p>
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
