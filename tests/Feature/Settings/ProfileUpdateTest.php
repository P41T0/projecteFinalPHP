<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\Section;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('profile.edit'))->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('a guest cannot replay an authenticated profile update', function () {
    $user = User::factory()->create();
    $page = $this->actingAs($user)->get(route('profile.edit'))->assertOk();
    preg_match_all('/wire:snapshot="([^"]+)"/', $page->getContent(), $matches);

    $snapshot = null;
    foreach ($matches[1] as $encoded) {
        $candidate = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $data = json_decode($candidate, true);
        if (($data['memo']['name'] ?? null) === 'pages::settings.profile') {
            $snapshot = $candidate;
            break;
        }
    }
    expect($snapshot)->not->toBeNull();

    $this->post(route('logout'))->assertRedirect();
    $this->withHeader('X-Livewire', 'true')
        ->postJson(app('livewire')->getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => ['name' => 'Changed', 'email' => 'changed@example.test'],
                'calls' => [['path' => '', 'method' => 'updateProfileInformation', 'params' => []]],
            ]],
        ])->assertUnauthorized();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => $user->name, 'email' => $user->email]);
});

test('profile updates require authentication and reject invalid or duplicate data', function () {
    $this->get(route('profile.edit'))->assertRedirect(route('login'));

    $user = User::factory()->create();
    $other = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('name', '')
        ->set('email', 'not-an-email')
        ->call('updateProfileInformation')
        ->assertHasErrors(['name', 'email']);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Valid name')
        ->set('email', $other->email)
        ->call('updateProfileInformation')
        ->assertHasErrors(['email']);

    expect($user->fresh()->name)->toBe($user->name)
        ->and($user->fresh()->email)->toBe($user->email);
});

test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-form')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});

test('deleting an account removes credentials and preserves unlinked order lines', function () {
    $user = User::factory()->create();
    $originalEmail = $user->email;
    $user->forceFill([
        'admin' => true,
        'remember_token' => 'previous-token',
        'two_factor_secret' => 'secret',
        'two_factor_recovery_codes' => 'recovery',
        'passkey_user_handle' => 'handle',
    ])->save();
    $passkey = $user->passkeys()->create([
        'name' => 'Device',
        'credential_id' => 'credential-to-remove',
        'credential' => [],
    ]);
    $store = new Store;
    $store->town = 'Test';
    $store->address = 'Test';
    $store->phone = '000';
    $store->email = 'store@example.test';
    $store->save();
    $order = new Order;
    $order->user_id = $user->id;
    $order->store_id = $store->id;
    $order->save();
    $section = new Section;
    $section->name_ca = $section->name_es = $section->name_en = 'Section';
    $section->description_ca = $section->description_es = $section->description_en = 'Section';
    $section->is_visible = true;
    $section->save();
    $product = new Product;
    $product->name_ca = $product->name_es = $product->name_en = 'Product';
    $product->description_ca = $product->description_es = $product->description_en = 'Product';
    $product->section_id = $section->id;
    $product->price = '9.99';
    $product->is_visible = true;
    $product->save();
    $order->products()->attach($product->id, ['quantity' => 2, 'unit_price' => '9.99']);
    $staleUser = $user->fresh();

    DB::table('password_reset_tokens')->insert(['email' => $originalEmail, 'token' => 'reset-token']);
    DB::table('sessions')->insert(['id' => 'other-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

    Livewire::actingAs($user)->test('pages::settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertHasNoErrors()
        ->assertRedirect('/');

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'user_id' => null]);
    $this->assertDatabaseHas('order_lines', ['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 2, 'unit_price' => '9.99']);
    $this->assertDatabaseMissing('passkeys', ['id' => $passkey->id]);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $originalEmail]);
    $this->assertDatabaseMissing('sessions', ['id' => 'other-session']);

    $staleUser->forceFill(['name' => 'Stale update'])->save();
    $this->assertDatabaseMissing('users', ['id' => $user->id]);
    expect(fn () => $staleUser->passkeys()->create([
        'name' => 'Stale passkey', 'credential_id' => 'stale-credential', 'credential' => [],
    ]))->toThrow(QueryException::class);

    expect(auth()->check())->toBeFalse();
    $sessionKey = Auth::guard('web')->getName();
    Auth::forgetGuards();
    $this->withSession([$sessionKey => $user->id])->get(route('cart.show'))->assertRedirect(route('login'));
    expect(auth()->check())->toBeFalse();
});

test('account deletion rolls back without logging out if persistence fails', function () {
    $user = User::factory()->create();
    $store = new Store;
    $store->town = 'Test';
    $store->address = 'Test';
    $store->phone = '000';
    $store->email = 'store@example.test';
    $store->save();
    $order = new Order;
    $order->user_id = $user->id;
    $order->store_id = $store->id;
    $order->save();
    $this->withoutExceptionHandling();

    $failOnce = true;
    DB::listen(function (QueryExecuted $query) use (&$failOnce): void {
        if ($failOnce && str_contains(strtolower($query->sql), 'delete from') && str_contains($query->sql, 'users')) {
            $failOnce = false;
            throw new RuntimeException('Simulated account deletion failure');
        }
    });

    expect(fn () => Livewire::actingAs($user)->test('pages::settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser'))->toThrow(RuntimeException::class, 'Simulated account deletion failure');

    $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email]);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'user_id' => $user->id]);
    expect(auth()->id())->toBe($user->id);
});
