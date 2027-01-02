<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\Order;
use App\Models\Passkey;
use App\Models\Product;
use App\Models\Section;
use App\Models\Store;
use App\Models\User;
use App\Policies\AdminPolicy;
use App\Policies\CatalogPolicy;
use App\Policies\OrderPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passkeys\Passkeys;
use Livewire\Livewire;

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
        Gate::policy(User::class, AdminPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Product::class, CatalogPolicy::class);
        Gate::policy(Section::class, CatalogPolicy::class);
        Gate::policy(Store::class, CatalogPolicy::class);

        // Apply the route's administrator check to Livewire updates as well.
        Livewire::addPersistentMiddleware([EnsureUserIsAdmin::class]);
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
