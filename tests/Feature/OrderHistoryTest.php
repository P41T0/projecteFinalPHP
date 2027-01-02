<?php

use App\Livewire\Storefront\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Section;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;

function historyStore(): Store
{
    $store = new Store;
    $store->town = 'Vic';
    $store->address = 'Test street';
    $store->phone = '000';
    $store->email = 'store@example.test';
    $store->save();

    return $store;
}

function historyProduct(): Product
{
    $section = new Section;
    $section->name_ca = $section->name_es = $section->name_en = 'Section';
    $section->description_ca = $section->description_es = $section->description_en = 'Section';
    $section->is_visible = true;
    $section->save();

    $product = new Product;
    $product->name_ca = $product->name_es = $product->name_en = 'History product';
    $product->description_ca = $product->description_es = $product->description_en = 'Description';
    $product->section_id = $section->id;
    $product->price = '99.00';
    $product->is_visible = true;
    $product->save();

    return $product;
}

function historyOrder(?User $user, Store $store, Product $product, bool $open = false): Order
{
    $order = new Order;
    $order->user_id = $user?->id;
    $order->store_id = $store->id;
    $order->is_open = $open;
    $order->save();
    $order->products()->attach($product->id, ['quantity' => 2, 'unit_price' => $open ? null : '12.30']);

    return $order;
}

test('customers see only their confirmed orders and their saved prices', function () {
    $store = historyStore();
    $product = historyProduct();
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $pending = historyOrder($customer, $store, $product);
    $collected = historyOrder($customer, $store, $product);
    $collected->collected_at = now();
    $collected->save();
    $cart = historyOrder($customer, $store, $product, true);
    $otherOrder = historyOrder($other, $store, $product);

    $this->get(route('orders.history'))->assertRedirect(route('login'));
    $this->actingAs($customer)->get(route('orders.history'))
        ->assertOk()
        ->assertSee($pending->id)
        ->assertSee($collected->id)
        ->assertDontSee($cart->id)
        ->assertDontSee($otherOrder->id)
        ->assertSee(__('cart.awaiting_collection'))
        ->assertSee(__('cart.collected'))
        ->assertSee('24.60')
        ->assertSee(route('orders.show', $pending));
    $this->get(route('orders.show', $otherOrder))->assertForbidden();
    $this->get(route('orders.show', $collected))->assertOk()->assertSee(__('cart.collected'));
    $this->get(route('dashboard'))->assertSee(route('orders.history'))->assertDontSee(route('admin.orders.pending'));
});

test('only administrators can review and mark confirmed orders as collected', function () {
    $store = historyStore();
    $product = historyProduct();
    $customer = User::factory()->create();
    $pending = historyOrder($customer, $store, $product);
    $anonymous = historyOrder(null, $store, $product);
    $cart = historyOrder($customer, $store, $product, true);
    $collected = historyOrder($customer, $store, $product);
    $collected->collected_at = now();
    $collected->save();
    $admin = User::factory()->create();
    $admin->forceFill(['admin' => true])->save();

    $this->get(route('admin.orders.pending'))->assertNotFound();
    $this->post(route('admin.orders.collect', $pending))->assertNotFound();
    $this->actingAs($customer)->get(route('admin.orders.pending'))->assertNotFound();
    $this->post(route('admin.orders.collect', $pending))->assertNotFound();
    $this->assertDatabaseHas('orders', ['id' => $pending->id, 'collected_at' => null]);

    $this->actingAs($admin)->get(route('admin.orders.pending'))
        ->assertOk()
        ->assertSee($pending->id)
        ->assertSee($anonymous->id)
        ->assertSee($customer->email)
        ->assertSee(__('cart.deleted_customer'))
        ->assertSee('History product')
        ->assertSee('12.30')
        ->assertSee('24.60')
        ->assertDontSee($cart->id)
        ->assertDontSee($collected->id)
        ->assertSee(route('admin.orders.collect', $pending));
    $this->get(route('admin.orders.collect', $pending))->assertMethodNotAllowed();
    $this->post(route('admin.orders.collect', $cart))->assertNotFound();
    Log::spy();
    $this->post(route('admin.orders.collect', $pending))
        ->assertRedirect(route('admin.orders.pending'))
        ->assertSessionHas('status', __('cart.collection_saved'));
    Log::shouldHaveReceived('info')
        ->with('Order collection recorded.', ['order_id' => $pending->id]);

    $timestamp = $pending->fresh()->collected_at;
    expect($timestamp)->not->toBeNull();
    $this->travel(1)->minute();
    $this->post(route('admin.orders.collect', $pending))
        ->assertRedirect(route('admin.orders.pending'))
        ->assertSessionHas('status', __('cart.already_collected'));
    expect($pending->fresh()->collected_at->equalTo($timestamp))->toBeTrue();
    $this->get(route('admin.orders.pending'))->assertDontSee($pending->id)->assertSee($anonymous->id);
    $this->actingAs($customer)->get(route('orders.history'))->assertSee($pending->id)->assertSee(__('cart.collected'));
});

test('empty history and pending list explain their state', function () {
    $customer = User::factory()->create();
    $admin = User::factory()->create();
    $admin->forceFill(['admin' => true])->save();

    $this->actingAs($customer)->get(route('orders.history'))->assertOk()->assertSee(__('cart.no_history'));
    $this->actingAs($admin)->get(route('admin.orders.pending'))->assertOk()->assertSee(__('cart.no_pending_orders'));
});

test('confirmed orders enter the collection queue without changing stock again on collection', function () {
    $store = historyStore();
    $product = historyProduct();
    $store->products()->attach($product->id, ['quantity' => 3]);
    $customer = User::factory()->create();
    $admin = User::factory()->create();
    $admin->forceFill(['admin' => true])->save();

    $this->actingAs($customer);
    addToCart($product)->assertHasNoErrors();
    $order = $customer->orders()->where('is_open', true)->firstOrFail();
    Livewire::test(Cart::class)->call('confirm')->assertRedirect(route('orders.show', $order));
    $this->get(route('orders.history'))->assertSee($order->id)->assertSee(__('cart.awaiting_collection'));
    $this->actingAs($admin)->get(route('admin.orders.pending'))->assertSee($order->id);
    $this->post(route('admin.orders.collect', $order))->assertRedirect(route('admin.orders.pending'));
    $this->assertDatabaseHas('store_inventory', ['store_id' => $store->id, 'product_id' => $product->id, 'quantity' => 2]);
    $this->actingAs($customer)->get(route('orders.history'))->assertSee($order->id)->assertSee(__('cart.collected'));
});
