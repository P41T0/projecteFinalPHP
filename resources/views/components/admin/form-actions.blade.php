@props(['cancel'])

<div class="sticky bottom-16 z-10 -mx-4 flex flex-wrap items-center gap-2 border-t border-green-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6 lg:bottom-0 dark:border-zinc-800 dark:bg-zinc-900/95">
    <flux:button type="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="images">{{ __('admin.save') }}</flux:button>
    <flux:button :href="$cancel" icon="x-mark" wire:navigate>{{ __('admin.cancel') }}</flux:button>
    {{ $slot }}
</div>
