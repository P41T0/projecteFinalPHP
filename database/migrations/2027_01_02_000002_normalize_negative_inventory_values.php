<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'store_inventory' => ['quantity'],
            'order_lines' => ['quantity', 'unit_price'],
            'products' => ['price'],
        ] as $table => $columns) {
            foreach ($columns as $column) {
                DB::table($table)->where($column, '<', 0)->update([$column => 0]);
            }
        }
    }

    public function down(): void
    {
        // The original negative values cannot be recovered without a backup.
    }
};
