@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="mt-6 flex items-center justify-between gap-3" aria-label="{{ __('storefront.pagination') }}">
        <flux:button icon="chevron-left" wire:click="previousPage" :disabled="$paginator->onFirstPage()">{{ __('storefront.previous') }}</flux:button>
        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('storefront.page_of', ['page' => $paginator->currentPage(), 'total' => $paginator->lastPage()]) }}</p>
        <flux:button icon-trailing="chevron-right" wire:click="nextPage" :disabled="! $paginator->hasMorePages()">{{ __('storefront.next') }}</flux:button>
    </nav>
@endif
