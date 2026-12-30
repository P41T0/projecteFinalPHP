<x-layouts::auth>
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('account.login_title')" :description="__('account.login_help')" />

        {{-- Session Status --}}
        <x-auth-session-status class="text-center" :status="session('status')" />

        @if (Laravel\Fortify\Features::canManagePasskeys())
            <x-passkey-verify />
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            {{-- Email Address --}}
            <flux:input
                name="email"
                :label="__('account.email_address')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />

            {{-- Password --}}
            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('account.password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('account.password')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute top-0 text-sm end-0" :href="route('password.request')" wire:navigate>
                        {{ __('account.forgot_your_password') }}
                    </flux:link>
                @endif
            </div>

            {{-- Remember Me --}}
            <flux:checkbox name="remember" :label="__('account.remember_me')" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                    {{ __('account.log_in_button') }}
                </flux:button>
            </div>
        </form>

        @if (Route::has('register'))
            <div class="space-x-1 text-sm text-center rtl:space-x-reverse text-zinc-600 dark:text-zinc-400">
                <span>{{ __('account.no_account') }}</span>
                <flux:link :href="route('register')" wire:navigate>{{ __('account.sign_up') }}</flux:link>
            </div>
        @endif
    </div>
</x-layouts::auth>
