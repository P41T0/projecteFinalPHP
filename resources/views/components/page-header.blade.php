@props(['title', 'subtitle' => null])

<header {{ $attributes->class('mb-6 flex flex-wrap items-end justify-between gap-3') }}>
    <div class="min-w-0">
        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-zinc-600 dark:text-zinc-400">{{ $subtitle }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</header>
