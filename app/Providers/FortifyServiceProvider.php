<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Livewire\Auth\ConfirmPassword;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\TwoFactorChallenge;
use App\Livewire\Auth\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        app()->booted($this->configureRouteThrottling(...));
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Render the authentication pages as Livewire components. Their forms still post to Fortify.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => app(Login::class)());
        Fortify::verifyEmailView(fn () => app(VerifyEmail::class)());
        Fortify::twoFactorChallengeView(fn () => app(TwoFactorChallenge::class)());
        Fortify::confirmPasswordView(fn () => app(ConfirmPassword::class)());
        Fortify::registerView(fn () => app(Register::class)());
        Fortify::resetPasswordView(fn () => app(ResetPassword::class)());
        Fortify::requestPasswordResetLinkView(fn () => app(ForgotPassword::class)());
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $username = $request->input(Fortify::username());
            $username = is_string($username) ? $username : '';
            $throttleKey = Str::transliterate(Str::lower($username.'|'.$request->ip()));

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('registration', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request) {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower($email) : '';

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });
    }

    private function configureRouteThrottling(): void
    {
        foreach ([
            'register.store' => 'throttle:registration',
            'password.email' => 'throttle:password-reset',
            'password.update' => 'throttle:password-reset',
            'passkey.login-options' => 'throttle:passkeys',
            'passkey.login' => 'throttle:passkeys',
            'passkey.store' => 'throttle:passkeys',
        ] as $routeName => $middleware) {
            $route = Route::getRoutes()->getByName($routeName);
            if ($route !== null) {
                $route->middleware($middleware);
            }
        }
    }
}
