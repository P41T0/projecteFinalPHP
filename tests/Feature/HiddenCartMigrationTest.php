<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

test('hidden product migration removes only open cart lines and refuses rollback', function () {
    $original = DB::getDefaultConnection();
    $config = config("database.connections.{$original}");
    $config['prefix'] = 'hidden_cart_'.strtolower(Str::random(8)).'_';
    if ($config['driver'] === 'sqlite') {
        $config['database'] = ':memory:';
    }

    config(['database.connections.hidden_cart_test' => $config]);
    DB::setDefaultConnection('hidden_cart_test');

    try {
        Schema::create('sections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->boolean('is_visible');
        });
        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('section_id')->constrained('sections');
            $table->boolean('is_visible');
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->boolean('is_open');
        });
        Schema::create('order_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('orders');
            $table->foreignUuid('product_id')->constrained('products');
            $table->integer('quantity');
        });

        $ids = [];
        foreach (['visible_section', 'hidden_section', 'visible', 'hidden_product', 'hidden_section_product', 'open', 'closed'] as $name) {
            $ids[$name] = (string) Str::uuid7();
        }
        DB::table('sections')->insert([
            ['id' => $ids['visible_section'], 'is_visible' => true],
            ['id' => $ids['hidden_section'], 'is_visible' => false],
        ]);
        DB::table('products')->insert([
            ['id' => $ids['visible'], 'section_id' => $ids['visible_section'], 'is_visible' => true],
            ['id' => $ids['hidden_product'], 'section_id' => $ids['visible_section'], 'is_visible' => false],
            ['id' => $ids['hidden_section_product'], 'section_id' => $ids['hidden_section'], 'is_visible' => true],
        ]);
        DB::table('orders')->insert([
            ['id' => $ids['open'], 'is_open' => true],
            ['id' => $ids['closed'], 'is_open' => false],
        ]);
        foreach (['open', 'closed'] as $order) {
            foreach (['visible', 'hidden_product', 'hidden_section_product'] as $product) {
                DB::table('order_lines')->insert([
                    'id' => (string) Str::uuid7(),
                    'order_id' => $ids[$order],
                    'product_id' => $ids[$product],
                    'quantity' => 2,
                ]);
            }
        }

        $migration = require database_path('migrations/2026_12_31_000001_remove_hidden_products_from_open_carts.php');
        $migration->up();
        $migration->up();
        expect(DB::table('order_lines')->where('order_id', $ids['open'])->pluck('product_id')->all())->toBe([$ids['visible']])
            ->and(DB::table('order_lines')->where('order_id', $ids['closed'])->count())->toBe(3);
        expect(fn () => $migration->down())->toThrow(RuntimeException::class, 'Restore a backup');
    } finally {
        foreach (['order_lines', 'orders', 'products', 'sections'] as $table) {
            Schema::dropIfExists($table);
        }
        DB::setDefaultConnection($original);
        DB::purge('hidden_cart_test');
    }
});
