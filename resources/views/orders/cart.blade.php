<x-layouts::app>
    {{-- This view calculates the cart summary and lets the user edit pivot quantities and the pickup store. --}}
    <div class="m-5 rounded-2xl border border-green-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <h3 class="text-center font-bold text-xl">{{ __('cart.title') }}</h3>
        @error('stock')
            <p class="text-center text-red-500" role="alert">{{ $message }}</p>
        @enderror
        @error('products')
            <p class="text-center text-red-500" role="alert">{{ $message }}</p>
        @enderror
        @error('store_id')
            <p class="text-center text-red-500" role="alert">{{ $message }}</p>
        @enderror
        @if ($productCount <= 0)
            <p> {{ __('cart.empty') }} <a
                    class="m-2 rounded bg-green-700 p-2 text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300"
                    href="{{ Route('home') }}">{{ __('cart.return_home') }}</a></p>
    </div>
@else
    <caption>
        {{ __('cart.quantity_help') }}

    </caption>
    <caption>{{ trans_choice('cart.product_count', $productCount) }}</caption>
    <p>{{ __('cart.total') }} {{ $totalPrice }}€</p>
    <p>{{ __('cart.remove_unsaved_changes') }}</p>
    <form class="text-center justify-center content-center" action="{{ route('cart.update', [$order->id]) }}"
        method="POST">
        @csrf


        <div class="m-auto mt-5 mb-5 w-fit">
            <table class=" border-verd5 border-solid border-5" border-style="solid">
                <tr>
                    <th>{{ __('cart.product_name') }}</th>
                    <th>{{ __('cart.quantity') }}</th>
                    <th>{{ __('cart.unit_price') }}</th>
                    <th>{{ __('cart.actions') }}</th>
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

                        <td class="text-right">
                            {{-- Zero removes the line; the input is limited to one through ten units. --}}
                            <input class="rounded-lg m-2 border-none text-right" type="number"
                                name="products[{{ $product->id }}]"
                                value="{{ old('products.' . $product->id, $product->pivot->quantity) }}" min="0"
                                max="10" required>
                            @error('products.' . $product->id)
                                <span class="text-red-500">{{ $message }}</span>
                            @enderror
                        </td>
                        <td class="text-right">{{ $product->price }}€</td>
                        <td>
                            <button type="submit" form="remove-product-{{ $product->id }}"
                                aria-label="{{ __('cart.remove_product', ['product' => $product->{'name_' . app()->getLocale()}]) }}"
                                class="m-2 cursor-pointer rounded bg-red-700 p-2 text-white hover:bg-red-800">
                                {{ __('cart.remove') }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <p>{{ __('cart.no_products') }}</p>
                @endforelse
            </table>
        </div>
        <div class="inline-block w-full py-2">
            <p>{{ __('cart.select_store') }}</p>
            <select class=" rounded-lg" name="store_id" id="" class="px-4 py-3 rounded-full">
                @foreach ($stores as $store)
                    <option value="{{ $store->id }}" {{ $store->id == $order->store_id ? 'selected' : '' }}>
                        {{ $store->town }}
                    </option>
                @endforeach
            </select>
        </div>
        <button class="m-2 rounded bg-green-700 p-2 text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300" type="submit">{{ __('cart.save') }}</button>
    </form>
    @foreach ($order->products as $product)
        <form id="remove-product-{{ $product->id }}" action="{{ route('cart.update', $order->id) }}" method="POST">
            @csrf
            <input type="hidden" name="products[{{ $product->id }}]" value="0">
            <input type="hidden" name="store_id" value="{{ $order->store_id }}">
        </form>
    @endforeach
    <div class="w-full inline-flex justify-center text-center mt-2">

        <p class="m-2">
            <a
                class="rounded bg-green-700 p-2 font-bold text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300" href="{{ route('home') }}">{{ __('cart.continue_shopping') }}</a>
        </p>
        <form class="m-2" method="POST" action="{{ route('orders.confirm', $order->id) }}"
            onsubmit="return confirm(@js(__('cart.confirm_prompt')))">
            @csrf
            <button type="submit" class="cursor-pointer rounded bg-green-700 p-2 font-bold text-white hover:bg-green-800 dark:bg-green-400 dark:text-green-950 dark:hover:bg-green-300">{{ __('cart.confirm_order') }}</button>
        </form>
    </div>
    </div>
    @endif
</x-layouts::app>
