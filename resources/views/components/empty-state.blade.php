@props(['message', 'icon' => 'inbox'])

<div {{ $attributes->class('flex flex-col items-center gap-3 rounded-xl border border-dashed border-zinc-300 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-900') }}>
    <flux:icon :name="$icon" class="size-10 text-zinc-400" />
    <p class="text-zinc-600 dark:text-zinc-300">{{ $message }}</p>
    {{ $slot }}
</div>
