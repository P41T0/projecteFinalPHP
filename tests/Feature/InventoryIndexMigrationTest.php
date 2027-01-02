<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

test('inventory index rollback preserves supporting foreign key indexes on MySQL', function () {
    $original = DB::getDefaultConnection();
    $config = config("database.connections.{$original}");
    $config['prefix'] = 'inventory_index_'.strtolower(Str::random(8)).'_';
    if ($config['driver'] === 'sqlite') {
        $config['database'] = ':memory:';
    }

    config(['database.connections.inventory_index_test' => $config]);
    DB::setDefaultConnection('inventory_index_test');

    try {
        Schema::create('stores', function (Blueprint $table) {
            $table->uuid('id')->primary();
        });
        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
        });
        Schema::create('store_inventory', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('product_id');
            $table->integer('quantity');
            $table->foreign('store_id')->references('id')->on('stores');
            $table->foreign('product_id')->references('id')->on('products');
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable();
            $table->boolean('is_open');
            $table->timestamp('created_at')->nullable();
        });

        $migration = require database_path('migrations/2027_01_02_000000_add_query_and_inventory_indexes.php');
        $migration->up();

        expect(Schema::hasIndex('store_inventory', ['store_id', 'product_id']))->toBeTrue();

        $migration->down();

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            expect(Schema::hasIndex('store_inventory', ['store_id']))->toBeTrue()
                ->and(Schema::hasIndex('store_inventory', ['product_id']))->toBeTrue();
        }
    } finally {
        foreach (['store_inventory', 'orders', 'products', 'stores'] as $table) {
            Schema::dropIfExists($table);
        }
        DB::setDefaultConnection($original);
        DB::purge('inventory_index_test');
    }
});
