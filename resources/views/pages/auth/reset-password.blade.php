<x-layouts::auth>
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('account.reset_password')" :description="__('account.enter_new_password')" />

        {{-- Session Status --}}
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-6">
            @csrf
            {{-- Token --}}
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            {{-- Email Address --}}
            <flux:input
                name="email"
                value="{{ request('email') }}"
                :label="__('account.email')"
                type="email"
                required
                autocomplete="email"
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
                <flux:button type="submit" variant="primary" class="w-full" data-test="reset-password-button">
                    {{ __('account.reset_password') }}
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::auth>
