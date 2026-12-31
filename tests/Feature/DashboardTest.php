<?php

use App\Models\Section;
use App\Models\User;

test('guests are redirected to the login page', function () {
    foreach ([
        route('dashboard'),
        route('contact'),
        route('cart.show'),
        route('profile.edit'),
        route('user-password.edit'),
        route('appearance.edit'),
        route('two-factor.show'),
    ] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
});

test('authenticated dashboard shows the same storefront as the home page', function () {
    $user = User::factory()->create();
    $user->forceFill(['email_verified_at' => now()])->save();
    $this->actingAs($user);

    $section = new Section;
    $section->name_ca = 'Secció compartida';
    $section->name_es = 'Sección compartida';
    $section->name_en = 'Shared storefront section';
    $section->description_ca = 'Descripció compartida';
    $section->description_es = 'Descripción compartida';
    $section->description_en = 'Shared storefront description';
    $section->is_visible = true;
    $section->save();

    $homeResponse = $this->get(route('home'))->assertOk();
    $dashboardResponse = $this->get(route('dashboard'))->assertOk();

    $homeResponse->assertSee('Shared storefront section')
        ->assertSee('Shared storefront description');
    $dashboardResponse->assertSee('Shared storefront section')
        ->assertSee('Shared storefront description')
        ->assertDontSee("You're logged in!");
});

test('authenticated users see the contact link but not administration', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('contact'))
        ->assertSee(__('storefront.contact'))
        ->assertDontSee(__('storefront.administration'))
        ->assertDontSee('Laravel Starter Kit')
        ->assertDontSee('livewire-starter-kit')
        ->assertDontSee('starter-kits#livewire');
});

test('shopping list navigation is available to guests and authenticated users', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('cart.show'))
        ->assertSee(__('cart.navigation'));

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('cart.show'))
        ->assertSee(__('cart.navigation'));
});

test('administrators see links to contact and administration', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['admin' => true])->save();
    $this->actingAs($admin);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('contact'))
        ->assertSee(route('stores.index'))
        ->assertSee(__('storefront.contact'))
        ->assertSee(__('storefront.administration'))
        ->assertDontSee('Laravel Starter Kit')
        ->assertDontSee('livewire-starter-kit')
        ->assertDontSee('starter-kits#livewire');
});
