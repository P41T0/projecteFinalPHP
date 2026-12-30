<x-layouts::auth :title="__('account.confirm_password')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('account.confirm_password')"
            :description="__('account.secure_area_help')"
        />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-6">
            @csrf

            <flux:input
                name="password"
                :label="__('account.password')"
                type="password"
                required
                autocomplete="current-password"
                :placeholder="__('account.password')"
                viewable
            />

            <flux:button variant="primary" type="submit" class="w-full" data-test="confirm-password-button">
                {{ __('account.confirm') }}
            </flux:button>
        </form>
    </div>
</x-layouts::auth>
