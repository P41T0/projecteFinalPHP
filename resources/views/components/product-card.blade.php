@props(['name', 'price', 'image', 'href'])

<div {{ $attributes->class('group flex h-full flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xs transition hover:border-green-400 hover:shadow-md dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-green-700') }}>
    <img class="aspect-square w-full bg-green-50 object-contain dark:bg-zinc-800" src="{{ $image }}" alt="{{ $name }}"
        width="480" height="480" loading="lazy" decoding="async">
    <div class="flex flex-1 flex-col gap-1 p-3">
        <p class="line-clamp-2 min-h-10 text-sm font-medium leading-5">{{ $name }}</p>
        <x-price :value="$price" class="text-lg" />
        <flux:button :href="$href" variant="primary" color="green" size="sm" class="mt-auto w-full">
            {{ __('storefront.buy') }}
        </flux:button>
    </div>
</div>
