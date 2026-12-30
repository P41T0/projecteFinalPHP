<x-layouts::auth>
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('account.create_an_account')" :description="__('account.registration_help')" />

        {{-- Session Status --}}
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6">
            @csrf
            {{-- Name --}}
            <flux:input
                name="name"
                :label="__('account.name')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('account.full_name')"
            />

            {{-- Email Address --}}
            <flux:input
                name="email"
                :label="__('account.email_address')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />

            {{-- Password --}}
            <flux:input
                name="password"
                :label="__('account.password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('account.password')"
                viewable
            />

            {{-- Confirm Password --}}
            <flux:input
                name="password_confirmation"
                :label="__('account.confirm_password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('account.confirm_password')"
                viewable
            />

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" data-test="register-user-button">
                    {{ __('account.create_account') }}
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-600 dark:text-zinc-400">
            <span>{{ __('account.already_have_account') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('account.log_in_button') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
