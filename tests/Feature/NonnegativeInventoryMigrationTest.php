<?php

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

test('nonnegative migrations normalize existing values and isolate prefixed constraints', function () {
    $original = DB::getDefaultConnection();
    $config = config("database.connections.{$original}");
    $config['prefix'] = 'nonnegative_'.strtolower(Str::random(8)).'_';
    if ($config['driver'] === 'sqlite') {
        $config['database'] = ':memory:';
    }

    config(['database.connections.nonnegative_test' => $config]);
    DB::setDefaultConnection('nonnegative_test');

    try {
        Schema::create('products', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->decimal('price', 10, 2);
        });
        Schema::create('store_inventory', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('quantity');
        });
        Schema::create('order_lines', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2)->nullable();
        });

        DB::table('products')->insert([['id' => 1, 'price' => -5], ['id' => 2, 'price' => 7]]);
        DB::table('store_inventory')->insert([['id' => 1, 'quantity' => -3], ['id' => 2, 'quantity' => 4]]);
        DB::table('order_lines')->insert([
            ['id' => 1, 'quantity' => -2, 'unit_price' => -9],
            ['id' => 2, 'quantity' => 3, 'unit_price' => null],
            ['id' => 3, 'quantity' => 0, 'unit_price' => 6],
        ]);

        $migration = require database_path('migrations/2027_01_02_000001_add_nonnegative_inventory_constraints.php');
        $migration->up();
        $migration->up();

        expect((float) DB::table('products')->where('id', 1)->value('price'))->toBe(0.0)
            ->and((float) DB::table('products')->where('id', 2)->value('price'))->toBe(7.0)
            ->and((int) DB::table('store_inventory')->where('id', 1)->value('quantity'))->toBe(0)
            ->and((int) DB::table('store_inventory')->where('id', 2)->value('quantity'))->toBe(4)
            ->and((int) DB::table('order_lines')->where('id', 1)->value('quantity'))->toBe(0)
            ->and((float) DB::table('order_lines')->where('id', 1)->value('unit_price'))->toBe(0.0)
            ->and(DB::table('order_lines')->where('id', 2)->value('unit_price'))->toBeNull()
            ->and((float) DB::table('order_lines')->where('id', 3)->value('unit_price'))->toBe(6.0);

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach ([['products', 'price'], ['store_inventory', 'quantity'], ['order_lines', 'quantity'], ['order_lines', 'unit_price']] as [$table, $column]) {
                expect(fn () => DB::table($table)->where('id', 1)->update([$column => -1]))->toThrow(QueryException::class);
            }
        }

        $migration->down();
        DB::table('products')->where('id', 1)->update(['price' => -1]);
        DB::table('store_inventory')->where('id', 1)->update(['quantity' => -1]);
        DB::table('order_lines')->where('id', 1)->update(['quantity' => -1, 'unit_price' => -1]);

        $followUp = require database_path('migrations/2027_01_02_000002_normalize_negative_inventory_values.php');
        $followUp->up();
        expect((float) DB::table('products')->where('id', 1)->value('price'))->toBe(0.0)
            ->and((int) DB::table('store_inventory')->where('id', 1)->value('quantity'))->toBe(0)
            ->and((int) DB::table('order_lines')->where('id', 1)->value('quantity'))->toBe(0)
            ->and((float) DB::table('order_lines')->where('id', 1)->value('unit_price'))->toBe(0.0)
            ->and(DB::table('order_lines')->where('id', 2)->value('unit_price'))->toBeNull();

        DB::setDefaultConnection($original);
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $constraint = DB::selectOne(
                "SELECT 1 AS found FROM information_schema.table_constraints WHERE constraint_schema = ? AND table_name = ? AND constraint_name = ? AND constraint_type = 'CHECK'",
                [DB::connection()->getDatabaseName(), DB::connection()->getTablePrefix().'products', 'products_price_nonnegative'],
            );
            expect($constraint)->not->toBeNull();
        }
    } finally {
        DB::setDefaultConnection('nonnegative_test');
        foreach (['order_lines', 'store_inventory', 'products'] as $table) {
            Schema::dropIfExists($table);
        }
        DB::setDefaultConnection($original);
        DB::purge('nonnegative_test');
    }
});
