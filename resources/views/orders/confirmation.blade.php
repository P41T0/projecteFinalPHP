<x-layouts::app>
    {{-- The controller provides a state code so the view distinguishes a first confirmation from a repeated visit. --}}
    <div class="m-5 rounded-2xl border border-green-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <h3 class="text-center font-bold text-xl">{{ __('cart.confirmed_title') }}</h3>
        <p>{{ $order->collected_at ? __('cart.collected') : __('cart.awaiting_collection') }}</p>
        <div class="m-auto w-fit mt-5 mb-5">
        <table class="">
            <tr>
                <th>{{ __('cart.product_name') }}</th>
                <th>{{ __('cart.quantity') }}</th>
                <th>{{ __('cart.unit_price') }}</th>
            </tr>

            @forelse ($order->products as $product)
                <tr>
                    @if (App::getLocale() == 'ca')
                        <td>{{ $product->name_ca }}</td>
                    @elseif(App::getLocale() == 'es')
                        <td>{{ $product->name_es }}</td>
                    @elseif(App::getLocale() == 'en')
                        <td>{{ $product->name_en }}</td>
                    @endif
                    <td class="text-right">{{ $product->pivot->quantity }}</td>
                    <td class="text-right">{{ $product->pivot->unit_price }}€</td>
                </tr>
            @empty
                <p>{{ __('cart.no_products') }}</p>
            @endforelse
        </table>
        </div>

        @switch($messageState)
            @case(0)
                <p>{{ __('cart.already_closed', ['total' => $totalPrice, 'store' => $store]) }}</p>
            @break

            @case(1)
                <p>{{ __('cart.no_products') }}</p>
            @break

            @case(2)
                <p>{{ __('cart.closed', ['total' => $totalPrice, 'store' => $store]) }}</p>
            @break

            @case(3)
                <p>{{ __('cart.wrong_user') }}</p>
            @break

            @default
                <p>{{ __('cart.error') }}</p>
            @break
        @endswitch
        <div class="w-full inline-flex justify-center text-center mt-2"></div>
        <p class="text-center">
            <a
                class="rounded bg-green-700 p-2 font-bold text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300" href="{{ route('home') }}">{{ __('cart.return_home') }}</a>
        </p>
    </div>
</x-layouts::app>
