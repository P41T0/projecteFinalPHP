@props(['name', 'price', 'image', 'href', 'priority' => false])

<div {{ $attributes->class('group relative flex h-full flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xs transition hover:border-green-400 hover:shadow-md dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-green-700') }}>
    <img class="aspect-square w-full bg-green-50 object-contain dark:bg-zinc-800" src="{{ $image }}" alt="{{ $name }}"
        width="480" height="480" decoding="async" @if ($priority) fetchpriority="high" @else loading="lazy" @endif>
    <div class="flex flex-1 flex-col gap-1 p-3">
        <p class="line-clamp-2 min-h-10 text-sm font-medium leading-5">{{ $name }}</p>
        <x-price :value="$price" class="text-lg" />
        {{-- The pseudo-element makes the whole card clickable. --}}
        <a href="{{ $href }}" wire:navigate
            class="mt-auto block w-full rounded-lg bg-accent px-3 py-1.5 text-center text-sm font-medium text-accent-foreground after:absolute after:inset-0">
            {{ __('storefront.buy') }}
        </a>
    </div>
</div>
