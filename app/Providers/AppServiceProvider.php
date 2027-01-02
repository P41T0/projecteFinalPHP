<?php

namespace App\Providers;

use App\Models\Passkey;
use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Passkeys::usePasskeyModel(Passkey::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    protected function configureDefaults(): void
    {
        // Use immutable date values throughout the application.
        Date::use(CarbonImmutable::class);

        // Prevent destructive database commands outside production-only migrations.
        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null
        );

        DB::listen(function (QueryExecuted $query): void {
            if ($query->time < 500) {
                return;
            }

            Log::warning('Slow database query.', [
                'duration_ms' => $query->time,
                'connection' => $query->connectionName,
                'sql' => $query->sql,
            ]);
        });
    }
}
