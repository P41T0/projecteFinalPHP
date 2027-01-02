<span data-test="cart-count">
    @if ($count > 0)
        <span aria-hidden="true" class="inline-flex min-w-5 justify-center rounded-full bg-green-700 px-1.5 text-xs leading-5 font-bold text-white dark:bg-green-400 dark:text-green-950">{{ $count }}</span>
    @endif
</span>
