@props(['product', 'name'])

@php($images = $product->images)
@php($mainSrcset = \App\Support\ProductImageUrl::srcset($images->first()))
@php($sizes = '(min-width: 640px) 36rem, 100vw')

<div {{ $attributes->class('mx-auto w-full max-w-xl') }} x-data="productGallery">
    <img x-ref="main" class="h-auto w-full" data-test="gallery-image"
        src="{{ \App\Support\ProductImageUrl::forImage($images->first()) }}"
        @if ($mainSrcset) srcset="{{ $mainSrcset }}" @endif sizes="{{ $sizes }}"
        alt="{{ $name }}" width="576" height="576" decoding="async" fetchpriority="high">

    @if ($images->count() > 1)
        <ul class="mt-3 flex justify-center gap-2 overflow-x-auto" aria-label="{{ __('storefront.product_images') }}">
            @foreach ($images as $image)
                <li class="shrink-0">
                    {{-- Without JavaScript the thumbnail opens the full image. --}}
                    <a href="{{ \App\Support\ProductImageUrl::forImage($image) }}" x-on:click.prevent="show"
                        data-test="gallery-thumbnail"
                        data-srcset="{{ \App\Support\ProductImageUrl::srcset($image) }}"
                        aria-current="{{ $loop->first ? 'true' : 'false' }}"
                        aria-label="{{ __('storefront.show_image', ['number' => $loop->iteration]) }}"
                        class="block rounded-lg border-2 border-transparent p-1 aria-[current=true]:border-green-600">
                        <img class="size-16 object-contain" src="{{ \App\Support\ProductImageUrl::forImage($image, 'small') }}"
                            alt="" width="64" height="64" loading="lazy" decoding="async">
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
