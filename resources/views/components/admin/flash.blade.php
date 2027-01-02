@if (session('message'))
    <flux:callout variant="success" icon="check-circle" class="mb-4" role="status" :heading="session('message')" />
@endif
