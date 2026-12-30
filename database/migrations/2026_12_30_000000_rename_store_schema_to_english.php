<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'seccio' => 'sections',
        'producte' => 'products',
        'botiga' => 'stores',
        'comanda' => 'orders',
        'estoc_botiga' => 'store_inventory',
        'linia_comanda' => 'order_lines',
    ];

    private const COLUMNS = [
        'sections' => [
            'nom' => 'name_ca',
            'nom_es' => 'name_es',
            'nom_en' => 'name_en',
            'descripcio' => 'description_ca',
            'descripcio_es' => 'description_es',
            'descripcio_en' => 'description_en',
            'mostra_sec' => 'is_visible',
        ],
        'products' => [
            'nom' => 'name_ca',
            'nom_es' => 'name_es',
            'nom_en' => 'name_en',
            'descripcio' => 'description_ca',
            'descripcio_es' => 'description_es',
            'descripcio_en' => 'description_en',
            'preu_unitari' => 'price',
            'seccio_id' => 'section_id',
            'foto' => 'image',
            'mostra_prod' => 'is_visible',
        ],
        'stores' => [
            'poblacio' => 'town',
            'adreca' => 'address',
            'correu' => 'email',
            'telefon' => 'phone',
        ],
        'orders' => [
            'usuari_id' => 'user_id',
            'botiga_id' => 'store_id',
            'oberta' => 'is_open',
        ],
        'store_inventory' => [
            'producte_id' => 'product_id',
            'botiga_id' => 'store_id',
            'quantitat' => 'quantity',
        ],
        'order_lines' => [
            'producte_id' => 'product_id',
            'comanda_id' => 'order_id',
            'quantitat' => 'quantity',
        ],
    ];

    public function up(): void
    {
        foreach (self::TABLES as $old => $new) {
            Schema::rename($old, $new);
        }

        foreach (self::COLUMNS as $table => $columns) {
            $this->renameColumns($table, $columns);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::COLUMNS, true) as $table => $columns) {
            $this->renameColumns($table, array_flip($columns));
        }

        foreach (array_reverse(self::TABLES, true) as $old => $new) {
            Schema::rename($new, $old);
        }
    }

    private function renameColumns(string $name, array $columns): void
    {
        foreach ($columns as $old => $new) {
            Schema::table($name, function (Blueprint $table) use ($old, $new) {
                $table->renameColumn($old, $new);
            });
        }
    }
};
