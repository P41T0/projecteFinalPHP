<?php

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Order;
use App\Models\User;
use App\Policies\AdminPolicy;
use App\Policies\OrderPolicy;
use Illuminate\Support\Facades\Gate;

test('order and administration policies enforce ownership and roles', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $admin = User::factory()->create();
    $admin->forceFill(['admin' => true])->save();
    $order = new Order;
    $order->user_id = $customer->id;
    $order->store_id = '00000000-0000-4000-8000-000000000000';
    $order->is_open = true;
    $closedOrder = clone $order;
    $closedOrder->is_open = false;

    expect(Gate::forUser($customer)->allows('view', $order))->toBeTrue()
        ->and(Gate::forUser($other)->allows('view', $order))->toBeFalse()
        ->and(Gate::forUser($customer)->allows('confirm', $order))->toBeTrue()
        ->and(Gate::forUser($customer)->allows('update', $order))->toBeTrue()
        ->and(Gate::forUser($customer)->allows('collect', $closedOrder))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('collect', $closedOrder))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('manage', $admin))->toBeTrue()
        ->and(Gate::forUser($customer)->allows('manage', $customer))->toBeFalse();
});

test('the application registers explicit policies', function () {
    expect(Gate::getPolicyFor(User::class))->toBeInstanceOf(AdminPolicy::class)
        ->and(Gate::getPolicyFor(Order::class))->toBeInstanceOf(OrderPolicy::class);
});

test('controllers and Livewire components do not use raw SQL', function () {
    $files = [
        ...glob(app_path('Http/Controllers/*.php')) ?: [],
        ...glob(app_path('Livewire/*/*.php')) ?: [],
        ...glob(app_path('Actions/*/*.php')) ?: [],
    ];
    foreach ($files as $file) {
        if (str_ends_with($file, '/HealthController.php') || str_ends_with($file, '\\HealthController.php')) {
            continue;
        }
        $content = file_get_contents($file);
        expect($content)
            ->not->toContain('DB::raw')
            ->and($content)->not->toContain('DB::select')
            ->and($content)->not->toContain('DB::statement');
    }
});

test('every administration component checks the administrator on each request', function () {
    $files = glob(app_path('Livewire/Admin/*.php')) ?: [];
    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        $class = 'App\\Livewire\\Admin\\'.basename($file, '.php');
        expect(class_uses_recursive($class))->toContain(AuthorizesAdmin::class);
    }
});

test('controllers do not import HTTP concerns into models', function () {
    foreach (glob(app_path('Models/*.php')) ?: [] as $file) {
        $content = file_get_contents($file);
        expect($content)->not->toContain('Illuminate\\Http');
    }
});

test('the content security policy does not allow dynamic evaluation', function () {
    $content = file_get_contents(app_path('Http/Middleware/SetSecurityHeaders.php'));
    expect($content)->not->toContain("'unsafe-eval'");
    preg_match('/script-src[^;]+/', $content, $matches);
    expect($matches[0] ?? '')->not->toContain("'unsafe-inline'");
});

test('authentication routes use dedicated throttles', function () {
    $content = file_get_contents(app_path('Http/Middleware/ThrottleAuthenticationRoutes.php'));
    expect($content)
        ->toContain("'register.store'")
        ->toContain("'password.email'")
        ->toContain("'password.update'")
        ->toContain("'passkey.login'");
});
