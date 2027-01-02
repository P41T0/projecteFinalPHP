<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\Section;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ParagonIE\ConstantTime\Base64UrlSafe;

beforeEach(fn () => fakeDemoIllustrations());

test('seeded application records use uuid version 7 ids and foreign keys', function () {
    Artisan::call('db:seed');

    $uuidColumns = [
        'users' => ['id'],
        'sections' => ['id'],
        'products' => ['id', 'section_id'],
        'stores' => ['id'],
        'orders' => ['id', 'user_id', 'store_id'],
        'store_inventory' => ['id', 'product_id', 'store_id'],
        'order_lines' => ['id', 'product_id', 'order_id'],
    ];

    foreach ($uuidColumns as $table => $columns) {
        foreach (DB::table($table)->get($columns) as $record) {
            foreach ($columns as $column) {
                expect(Str::isUuid($record->{$column}, 7))->toBeTrue();
            }
        }
    }

    $producte = Product::query()->with(['section', 'stores'])->firstOrFail();
    $comanda = Order::query()->with(['user', 'products'])->firstOrFail();

    expect(Str::isUuid($producte->getKey(), 7))->toBeTrue()
        ->and($producte->section)->toBeInstanceOf(Section::class)
        ->and($producte->stores)->not->toBeEmpty()
        ->and($comanda->user)->toBeInstanceOf(User::class)
        ->and($comanda->products)->not->toBeEmpty();

    $botiga = new Store;
    $botiga->town = 'UUID test';
    $botiga->address = 'Test';
    $botiga->phone = '000000000';
    $botiga->email = 'uuid-test@example.com';
    $botiga->save();

    $producte->stores()->attach($botiga->id, ['quantity' => 1]);
    $estocId = DB::table('store_inventory')
        ->where('store_id', $botiga->id)
        ->value('id');

    expect(Str::isUuid($estocId, 7))->toBeTrue();

    $newProducte = new Product;
    $newProducte->name_ca = 'Test';
    $newProducte->name_es = 'Test';
    $newProducte->name_en = 'Test';
    $newProducte->description_ca = 'Test';
    $newProducte->description_es = 'Test';
    $newProducte->description_en = 'Test';
    $newProducte->price = 1;
    $newProducte->section_id = $producte->section_id;
    $newProducte->is_visible = false;
    $newProducte->save();

    $comanda->products()->attach($newProducte->id, ['quantity' => 1]);
    $orderLineId = DB::table('order_lines')
        ->where('order_id', $comanda->id)
        ->where('product_id', $newProducte->id)
        ->value('id');

    expect(Str::isUuid($orderLineId, 7))->toBeTrue()
        ->and($newProducte->orders()->whereKey($comanda->id)->exists())->toBeTrue();
});

test('demo seeding is repeatable without replacing existing records', function () {
    Artisan::call('db:seed');

    $tables = ['users', 'sections', 'products', 'stores', 'orders', 'store_inventory', 'order_lines'];
    $ids = [];

    foreach ($tables as $table) {
        $ids[$table] = DB::table($table)->orderBy('id')->pluck('id')->all();
        expect($ids[$table])->not->toBeEmpty();
    }

    Artisan::call('db:seed');

    foreach ($tables as $table) {
        expect(DB::table($table)->orderBy('id')->pluck('id')->all())->toBe($ids[$table]);
    }

    $this->assertDatabaseHas('sections', ['name_ca' => 'Telefonia mòbil']);
});

test('demo seeding leaves a populated database unchanged', function () {
    $user = User::factory()->create();

    Artisan::call('db:seed');

    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseHas('users', ['id' => $user->id, 'admin' => false]);
    $this->assertDatabaseCount('sections', 0);
    $this->assertDatabaseCount('products', 0);
});

test('legacy identifiers are migrated without breaking relationships or changing uuid7 identifiers', function () {
    $original = DB::getDefaultConnection();
    $config = config("database.connections.{$original}");
    $config['prefix'] = 'uuid_'.strtolower(Str::random(8)).'_';
    if ($config['driver'] === 'sqlite') {
        $config['database'] = ':memory:';
    }
    config(['database.connections.uuid_legacy_test' => $config]);
    DB::setDefaultConnection('uuid_legacy_test');

    try {
        Artisan::call('migrate', ['--database' => 'uuid_legacy_test', '--force' => true]);
        $constraintsMigration = require database_path('migrations/2027_01_02_000001_add_nonnegative_inventory_constraints.php');
        $constraintsMigration->down();
        $imagesMigration = require database_path('migrations/2027_01_03_000000_create_product_images_table.php');
        $imagesMigration->down();
        $schemaMigration = require database_path('migrations/2026_12_30_000000_rename_store_schema_to_english.php');
        $schemaMigration->down();

        $ids = [];
        foreach (['users', 'seccio', 'producte', 'botiga', 'comanda', 'estoc_botiga', 'linia_comanda', 'passkeys'] as $table) {
            $ids[$table] = (string) Str::uuid();
        }

        $user = User::factory()->create(['id' => $ids['users']]);
        $unchanged = User::factory()->create();
        $withoutPasskey = User::factory()->create(['id' => (string) Str::uuid()]);
        $handle = random_bytes(32);
        DB::table('seccio')->insert([
            'id' => $ids['seccio'], 'nom' => 'Section', 'nom_es' => 'Section', 'nom_en' => 'Section',
            'descripcio' => 'Section', 'descripcio_es' => 'Section', 'descripcio_en' => 'Section', 'mostra_sec' => true,
        ]);
        DB::table('producte')->insert([
            'id' => $ids['producte'], 'seccio_id' => $ids['seccio'], 'nom' => 'Product', 'nom_es' => 'Product',
            'nom_en' => 'Product', 'descripcio' => 'Product', 'descripcio_es' => 'Product',
            'descripcio_en' => 'Product', 'preu_unitari' => 1, 'mostra_prod' => true,
        ]);
        DB::table('botiga')->insert([
            'id' => $ids['botiga'], 'poblacio' => 'Store', 'adreca' => 'Address',
            'correu' => 'store@example.test', 'telefon' => '123456789',
        ]);
        DB::table('comanda')->insert([
            'id' => $ids['comanda'], 'usuari_id' => $ids['users'], 'botiga_id' => $ids['botiga'],
        ]);
        DB::table('estoc_botiga')->insert([
            'id' => $ids['estoc_botiga'], 'producte_id' => $ids['producte'], 'botiga_id' => $ids['botiga'], 'quantitat' => 3,
        ]);
        DB::table('linia_comanda')->insert([
            'id' => $ids['linia_comanda'], 'producte_id' => $ids['producte'], 'comanda_id' => $ids['comanda'], 'quantitat' => 2,
        ]);
        DB::table('passkeys')->insert([
            'id' => $ids['passkeys'], 'user_id' => $ids['users'], 'name' => 'Device',
            'credential_id' => 'credential', 'credential' => json_encode(['userHandle' => Base64UrlSafe::encodeUnpadded($handle)]),
        ]);
        DB::table('sessions')->insert([
            'id' => 'old-session', 'user_id' => $ids['users'], 'payload' => '', 'last_activity' => time(),
        ]);

        $migration = require database_path('migrations/2026_11_22_000002_migrate_application_ids_to_uuid7.php');
        $failOnce = true;
        DB::listen(function (QueryExecuted $query) use (&$failOnce) {
            if ($failOnce && str_starts_with(strtolower($query->sql), 'update ') && str_contains($query->sql, 'producte')) {
                $failOnce = false;
                throw new RuntimeException('Simulated identifier migration failure');
            }
        });
        expect(fn () => $migration->up())->toThrow(RuntimeException::class, 'Simulated identifier migration failure');
        foreach ($ids as $table => $oldId) {
            expect(DB::table($table)->where('id', $oldId)->exists())->toBeTrue();
        }
        expect(DB::table('sessions')->where('id', 'old-session')->exists())->toBeTrue();

        $migration->up();
        $migration->up();

        foreach ($ids as $table => $oldId) {
            expect(DB::table($table)->where('id', $oldId)->exists())->toBeFalse();
            foreach (DB::table($table)->pluck('id') as $id) {
                expect(Str::isUuid($id, 7))->toBeTrue();
            }
        }

        $schemaMigration->up();
        $constraintsMigration->up();
        $imagesMigration->up();

        $migrated = User::query()->where('email', $user->email)->firstOrFail();
        $order = Order::query()->with(['user', 'products'])->firstOrFail();
        $product = Product::query()->with(['section', 'stores'])->firstOrFail();
        expect($migrated->getPasskeyUserHandle())->toBe($handle)
            ->and(User::query()->findOrFail($unchanged->id)->passkey_user_handle)->toBeNull()
            ->and(User::query()->where('email', $withoutPasskey->email)->firstOrFail()->passkey_user_handle)->toBeNull()
            ->and($order->user->id)->toBe($migrated->id)
            ->and($order->products->first()->id)->toBe($product->id)
            ->and($order->store_id)->toBe($product->stores->first()->id)
            ->and($product->section->name_ca)->toBe('Section')
            ->and($migrated->passkeys()->firstOrFail()->credential_id)->toBe('credential')
            ->and(DB::table('sessions')->where('id', 'old-session')->exists())->toBeFalse();

        expect(fn () => $migration->down())->toThrow(LogicException::class);
    } finally {
        Schema::disableForeignKeyConstraints();
        foreach (['product_images', 'order_lines', 'store_inventory', 'orders', 'products', 'stores', 'sections',
            'linia_comanda', 'estoc_botiga', 'comanda', 'producte', 'botiga', 'seccio',
            'passkeys', 'sessions', 'password_reset_tokens', 'users', 'cache', 'cache_locks',
            'jobs', 'job_batches', 'failed_jobs', 'migrations'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
        DB::setDefaultConnection($original);
        DB::purge('uuid_legacy_test');
    }
})->group('historical-migrations');

test('inventory rejects references to missing products and stores', function () {
    expect(fn () => DB::table('store_inventory')->insert([
        'id' => (string) Str::uuid7(),
        'product_id' => (string) Str::uuid7(),
        'store_id' => (string) Str::uuid7(),
        'quantity' => 1,
    ]))->toThrow(QueryException::class);
});
