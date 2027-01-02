<div wire:poll.30s>
    <x-admin.tabs />
    <x-page-header :title="__('admin.queue_status')">
        <flux:button icon="arrow-path" wire:click="$refresh">{{ __('admin.refresh') }}</flux:button>
    </x-page-header>

    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($queues as $queue => $size)
            <div class="rounded-xl border border-green-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <dt class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('admin.queue_name', ['queue' => $queue]) }}</dt>
                <dd class="text-3xl font-bold" data-test="queue-{{ $queue }}">{{ $size }}</dd>
            </div>
        @endforeach
        <div @class(['rounded-xl border bg-white p-4 shadow-sm dark:bg-zinc-900', 'border-red-500' => $failedJobs > 0, 'border-green-200 dark:border-zinc-800' => $failedJobs === 0])>
            <dt class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('admin.failed_jobs') }}</dt>
            <dd class="text-3xl font-bold" data-test="failed-jobs">{{ $failedJobs }}</dd>
        </div>
    </dl>
</div>
