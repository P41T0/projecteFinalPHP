<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main id="main-content" class="pb-24 lg:pb-8">
        <div class="mx-auto w-full max-w-7xl">
            {{ $slot }}
        </div>
    </flux:main>
</x-layouts::app.sidebar>
