<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

test('collection migration treats existing orders as pending and protects recorded collections on rollback', function () {
    $original = DB::getDefaultConnection();
    $config = config("database.connections.{$original}");
    $config['prefix'] = 'collection_'.strtolower(Str::random(8)).'_';
    if ($config['driver'] === 'sqlite') {
        $config['database'] = ':memory:';
    }

    config(['database.connections.collection_migration_test' => $config]);
    DB::setDefaultConnection('collection_migration_test');

    try {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->boolean('is_open');
            $table->timestamp('created_at')->useCurrent();
        });
        $id = (string) Str::uuid7();
        DB::table('orders')->insert(['id' => $id, 'is_open' => false]);
        $migration = require database_path('migrations/2026_12_31_000000_add_order_collection_tracking.php');
        $migration->up();

        expect(DB::table('orders')->where('id', $id)->value('collected_at'))->toBeNull();
        DB::table('orders')->where('id', $id)->update(['collected_at' => now()]);
        expect(fn () => $migration->down())->toThrow(RuntimeException::class, 'Restore a backup');
        expect(Schema::hasColumn('orders', 'collected_at'))->toBeTrue();
        DB::table('orders')->where('id', $id)->update(['collected_at' => null]);
        $migration->down();
        expect(Schema::hasColumn('orders', 'collected_at'))->toBeFalse();
    } finally {
        Schema::dropIfExists('orders');
        DB::setDefaultConnection($original);
        DB::purge('collection_migration_test');
    }
});
