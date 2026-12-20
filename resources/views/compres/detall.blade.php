<x-layouts::app>
    {{-- This view calculates the cart summary and lets the user edit pivot quantities and the pickup store. --}}
    <div class="m-5 rounded-2xl border border-green-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <h3 class="text-center font-bold text-xl">{{ __('Productes afegits a la llista de la compra') }}</h3>
        @if ($numProductes <= 0)
            <p> {{ __('No tens cap producte introduit en la llista de la compra en aquests moments.') }} <a
                    class="m-2 rounded bg-green-700 p-2 text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300"
                    href="{{ Route('inici') }}">{{ __('Prem aquí per a tornar a la pàgina inicial') }}</a></p>
    </div>
@else
    <caption>
        {{ __("Selecciona la quantitat del producte que vols comprar entre 1 i 10 i guarda els canvis. Si selecciones 0, el producte s'eliminarà de la comanda.") }}

    </caption>
    @if ($numProductes == 1)
        <caption>{{ __('Tens ') }} {{ $numProductes }}{{ __(' producte afegit a aquesta comanda') }}</caption>
    @else
        <caption>{{ __('Tens ') }} {{ $numProductes }}{{ __(' productes afegits a aquesta comanda') }}</caption>
    @endif
    <p>{{ __('Preu total dels productes de la llista de la compra:') }} {{ $preuTotal }}€</p>
    <form class="text-center justify-center content-center" action="{{ route('actualiza.quantitat', [$comanda->id]) }}"
        method="POST">
        @csrf


        <div class="m-auto mt-5 mb-5 w-fit">
            <table class=" border-verd5 border-solid border-5" border-style="solid">
                <tr>
                    <th>{{ __('Nom del producte') }}</th>
                    <th>{{ __('Quantitat') }}</th>
                    <th>{{ __('Preu unitari') }}</th>
                </tr>

                @forelse ($comanda->productes as $prod)
                    <tr>
                        @if (App::getLocale() == 'ca')
                            <td>{{ $prod->nom }}</td>
                        @elseif(App::getLocale() == 'es')
                            <td>{{ $prod->nom_es }}</td>
                        @elseif(App::getLocale() == 'en')
                            <td>{{ $prod->nom_en }}</td>
                        @endif

                        <td class="text-right">
                            {{-- Zero removes the line; the input is limited to one through ten units. --}}
                            <input class="rounded-lg m-2 border-none text-right" type="number"
                                name="productes[{{ $prod->id }}]"
                                value="{{ old('productes.' . $prod->id, $prod->pivot->quantitat) }}" min="0"
                                max="10" required>
                            @error('productes.' . $prod->id)
                                <span class="text-red-500">{{ $message }}</span>
                            @enderror
                        </td>
                        <td class="text-right">{{ $prod->preu_unitari }}€</td>
                    </tr>
                @empty
                    <p>{{ __('No hi ha cap producte comprat en la comanda actual') }}</p>
                @endforelse
            </table>
        </div>
        <div class="inline-block w-full py-2">
            <p>{{ __('Selecciona la botiga on recolliràs la comanda') }}</p>
            <select class=" rounded-lg" name="botiga" id="" class="px-4 py-3 rounded-full">
                @foreach ($botigues as $botiga)
                    <option value="{{ $botiga->id }}" {{ $botiga->id == $comanda->botiga_id ? 'selected' : '' }}>
                        {{ $botiga->poblacio }}
                    </option>
                @endforeach
            </select>
        </div>
        <button class="m-2 rounded bg-green-700 p-2 text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300" type="submit">{{ __('Guardar canvis') }}</button>
    </form>
    <div class="w-full inline-flex justify-center text-center mt-2">

        <p class="m-2">
            <a
                class="rounded bg-green-700 p-2 font-bold text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300" href="{{ route('inici') }}">{{ __('Seguir comprant') }}</a>
        </p>
        <p class="m-2">
            <a class="rounded bg-green-700 p-2 font-bold text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300"
                onclick="return confirm('{{ __('Estàs segur que vols confirmar la compra?') }}')"href="{{ route('confirma.compres', $comanda->id) }}">{{ __('Confirma la comanda') }}</a>
        </p>
    </div>
    </div>
    @endif
</x-layouts::app>
