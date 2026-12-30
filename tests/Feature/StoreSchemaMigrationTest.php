<?php

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

test('store schema rename preserves data, foreign keys and rollback', function () {
    $original = DB::getDefaultConnection();
    $config = config("database.connections.{$original}");
    $config['prefix'] = 'rename_'.strtolower(Str::random(8)).'_';
    if ($config['driver'] === 'sqlite') {
        $config['database'] = ':memory:';
    }

    config(['database.connections.schema_rename_test' => $config]);
    DB::setDefaultConnection('schema_rename_test');

    try {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
        });
        foreach ([
            '2023_11_21_080001_create_seccio_table.php',
            '2023_11_21_080032_create_producte_table.php',
            '2023_11_21_080048_create_botiga_table.php',
            '2023_11_21_080103_create_comanda_table.php',
            '2023_11_21_080138_create_estoc_botiga_table.php',
            '2023_11_21_080210_create_linia_comanda_table.php',
        ] as $filename) {
            (require database_path("migrations/{$filename}"))->up();
        }
        $indexes = require database_path('migrations/2026_11_22_000000_add_store_query_indexes.php');
        $indexes->up();

        $ids = [];
        foreach (['user', 'section', 'product', 'store', 'order', 'stock', 'line'] as $name) {
            $ids[$name] = (string) Str::uuid7();
        }
        DB::table('users')->insert(['id' => $ids['user']]);
        DB::table('seccio')->insert([
            'id' => $ids['section'], 'nom' => 'Català', 'nom_es' => 'Español', 'nom_en' => 'English',
            'descripcio' => 'ca', 'descripcio_es' => 'es', 'descripcio_en' => 'en', 'mostra_sec' => true,
        ]);
        DB::table('producte')->insert([
            'id' => $ids['product'], 'seccio_id' => $ids['section'], 'nom' => 'Producte',
            'nom_es' => 'Producto', 'nom_en' => 'Product', 'descripcio' => 'ca',
            'descripcio_es' => 'es', 'descripcio_en' => 'en', 'preu_unitari' => 12,
            'foto' => 'image.png', 'mostra_prod' => true,
        ]);
        DB::table('botiga')->insert([
            'id' => $ids['store'], 'poblacio' => 'Vic', 'adreca' => 'Street',
            'correu' => 'store@example.test', 'telefon' => '123',
        ]);
        DB::table('comanda')->insert([
            'id' => $ids['order'], 'usuari_id' => $ids['user'], 'botiga_id' => $ids['store'], 'oberta' => true,
        ]);
        DB::table('estoc_botiga')->insert([
            'id' => $ids['stock'], 'producte_id' => $ids['product'], 'botiga_id' => $ids['store'], 'quantitat' => 4,
        ]);
        DB::table('linia_comanda')->insert([
            'id' => $ids['line'], 'producte_id' => $ids['product'], 'comanda_id' => $ids['order'], 'quantitat' => 2,
        ]);

        $renames = [
            'seccio' => ['sections', ['nom' => 'name_ca', 'nom_es' => 'name_es', 'nom_en' => 'name_en', 'descripcio' => 'description_ca', 'descripcio_es' => 'description_es', 'descripcio_en' => 'description_en', 'mostra_sec' => 'is_visible']],
            'producte' => ['products', ['nom' => 'name_ca', 'nom_es' => 'name_es', 'nom_en' => 'name_en', 'descripcio' => 'description_ca', 'descripcio_es' => 'description_es', 'descripcio_en' => 'description_en', 'preu_unitari' => 'price', 'seccio_id' => 'section_id', 'foto' => 'image', 'mostra_prod' => 'is_visible']],
            'botiga' => ['stores', ['poblacio' => 'town', 'adreca' => 'address', 'correu' => 'email', 'telefon' => 'phone']],
            'comanda' => ['orders', ['usuari_id' => 'user_id', 'botiga_id' => 'store_id', 'oberta' => 'is_open']],
            'estoc_botiga' => ['store_inventory', ['producte_id' => 'product_id', 'botiga_id' => 'store_id', 'quantitat' => 'quantity']],
            'linia_comanda' => ['order_lines', ['producte_id' => 'product_id', 'comanda_id' => 'order_id', 'quantitat' => 'quantity']],
        ];
        $before = [];
        foreach ($renames as $old => [$new, $columns]) {
            $before[$old] = (array) DB::table($old)->sole();
        }

        $migration = require database_path('migrations/2026_12_30_000000_rename_store_schema_to_english.php');
        $migration->up();

        foreach ($renames as $old => [$new, $columns]) {
            $expected = [];
            foreach ($before[$old] as $column => $value) {
                $expected[$columns[$column] ?? $column] = $value;
            }
            expect((array) DB::table($new)->sole())->toEqual($expected);
        }

        expect(Schema::hasTable('seccio'))->toBeFalse()
            ->and(DB::table('sections')->where('id', $ids['section'])->value('name_ca'))->toBe('Català')
            ->and(DB::table('products')->where('id', $ids['product'])->value('section_id'))->toBe($ids['section'])
            ->and(DB::table('products')->where('id', $ids['product'])->value('image'))->toBe('image.png')
            ->and(DB::table('stores')->where('id', $ids['store'])->value('town'))->toBe('Vic')
            ->and(DB::table('orders')->where('id', $ids['order'])->value('user_id'))->toBe($ids['user'])
            ->and(DB::table('store_inventory')->where('id', $ids['stock'])->value('quantity'))->toEqual(4)
            ->and(DB::table('order_lines')->where('id', $ids['line'])->value('quantity'))->toEqual(2);
        expect(fn () => DB::table('order_lines')->insert([
            'id' => (string) Str::uuid7(), 'product_id' => (string) Str::uuid7(),
            'order_id' => $ids['order'], 'quantity' => 1,
        ]))->toThrow(QueryException::class);

        $migration->down();
        foreach ($renames as $old => [$new, $columns]) {
            expect((array) DB::table($old)->sole())->toEqual($before[$old]);
        }
        expect(Schema::hasTable('sections'))->toBeFalse()
            ->and(DB::table('seccio')->where('id', $ids['section'])->value('nom'))->toBe('Català')
            ->and(DB::table('producte')->where('id', $ids['product'])->value('seccio_id'))->toBe($ids['section'])
            ->and(DB::table('estoc_botiga')->where('id', $ids['stock'])->value('quantitat'))->toEqual(4)
            ->and(DB::table('linia_comanda')->where('id', $ids['line'])->value('quantitat'))->toEqual(2);
        $indexes->down();
    } finally {
        Schema::disableForeignKeyConstraints();
        foreach (['order_lines', 'store_inventory', 'orders', 'products', 'stores', 'sections',
            'linia_comanda', 'estoc_botiga', 'comanda', 'producte', 'botiga', 'seccio', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
        DB::setDefaultConnection($original);
        DB::purge('schema_rename_test');
    }
});
