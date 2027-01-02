<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        if (DB::table('store_inventory')->where('quantity', '<', 0)->exists()
            || DB::table('order_lines')->where('quantity', '<', 0)->exists()
            || DB::table('order_lines')->where('unit_price', '<', 0)->exists()
            || DB::table('products')->where('price', '<', 0)->exists()) {
            throw new RuntimeException('Resolve negative inventory, quantity, or price values before applying nonnegative constraints.');
        }

        DB::statement('ALTER TABLE store_inventory ADD CONSTRAINT store_inventory_quantity_nonnegative CHECK (quantity >= 0)');
        DB::statement('ALTER TABLE order_lines ADD CONSTRAINT order_lines_quantity_nonnegative CHECK (quantity >= 0)');
        DB::statement('ALTER TABLE order_lines ADD CONSTRAINT order_lines_unit_price_nonnegative CHECK (unit_price IS NULL OR unit_price >= 0)');
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_nonnegative CHECK (price >= 0)');
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement('ALTER TABLE products DROP CHECK products_price_nonnegative');
        DB::statement('ALTER TABLE order_lines DROP CHECK order_lines_unit_price_nonnegative');
        DB::statement('ALTER TABLE order_lines DROP CHECK order_lines_quantity_nonnegative');
        DB::statement('ALTER TABLE store_inventory DROP CHECK store_inventory_quantity_nonnegative');
    }
};
