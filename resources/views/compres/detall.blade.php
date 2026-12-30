<x-layouts::app>
    {{-- This view calculates the cart summary and lets the user edit pivot quantities and the pickup store. --}}
    <div class="m-5 rounded-2xl border border-green-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <h3 class="text-center font-bold text-xl">{{ __('cart.title') }}</h3>
        @if ($numProductes <= 0)
            <p> {{ __('cart.empty') }} <a
                    class="m-2 rounded bg-green-700 p-2 text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300"
                    href="{{ Route('inici') }}">{{ __('cart.return_home') }}</a></p>
    </div>
@else
    <caption>
        {{ __('cart.quantity_help') }}

    </caption>
    <caption>{{ trans_choice('cart.product_count', $numProductes) }}</caption>
    <p>{{ __('cart.total') }} {{ $preuTotal }}€</p>
    <form class="text-center justify-center content-center" action="{{ route('actualiza.quantitat', [$comanda->id]) }}"
        method="POST">
        @csrf


        <div class="m-auto mt-5 mb-5 w-fit">
            <table class=" border-verd5 border-solid border-5" border-style="solid">
                <tr>
                    <th>{{ __('cart.product_name') }}</th>
                    <th>{{ __('cart.quantity') }}</th>
                    <th>{{ __('cart.unit_price') }}</th>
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
                    <p>{{ __('cart.no_products') }}</p>
                @endforelse
            </table>
        </div>
        <div class="inline-block w-full py-2">
            <p>{{ __('cart.select_store') }}</p>
            <select class=" rounded-lg" name="botiga" id="" class="px-4 py-3 rounded-full">
                @foreach ($botigues as $botiga)
                    <option value="{{ $botiga->id }}" {{ $botiga->id == $comanda->botiga_id ? 'selected' : '' }}>
                        {{ $botiga->poblacio }}
                    </option>
                @endforeach
            </select>
        </div>
        <button class="m-2 rounded bg-green-700 p-2 text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300" type="submit">{{ __('cart.save') }}</button>
    </form>
    <div class="w-full inline-flex justify-center text-center mt-2">

        <p class="m-2">
            <a
                class="rounded bg-green-700 p-2 font-bold text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300" href="{{ route('inici') }}">{{ __('cart.continue_shopping') }}</a>
        </p>
        <form class="m-2" method="POST" action="{{ route('confirma.compres.store', $comanda->id) }}"
            onsubmit="return confirm(@js(__('cart.confirm_prompt')))">
            @csrf
            <button type="submit" class="cursor-pointer rounded bg-green-700 p-2 font-bold text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300">{{ __('cart.confirm_order') }}</button>
        </form>
    </div>
    </div>
    @endif
</x-layouts::app>
