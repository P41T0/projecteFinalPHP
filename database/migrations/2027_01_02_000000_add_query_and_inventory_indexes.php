<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateInventory = DB::table('store_inventory')
            ->select(['store_id', 'product_id'])
            ->groupBy('store_id', 'product_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateInventory) {
            throw new RuntimeException('Resolve duplicate store inventory rows before adding the inventory uniqueness constraint.');
        }

        if (! Schema::hasIndex('store_inventory', ['store_id', 'product_id'])) {
            Schema::table('store_inventory', function (Blueprint $table) {
                $table->unique(['store_id', 'product_id'], 'store_inventory_store_product_unique');
            });
        }

        if (! Schema::hasIndex('orders', ['user_id', 'is_open', 'created_at'])) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index(['user_id', 'is_open', 'created_at'], 'orders_history_lookup_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('orders', 'orders_history_lookup_idx')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex('orders_history_lookup_idx');
            });
        }

        if (Schema::hasIndex('store_inventory', 'store_inventory_store_product_unique')) {
            if (DB::connection()->getDriverName() === 'mysql' || DB::connection()->getDriverName() === 'mariadb') {
                if (! Schema::hasIndex('store_inventory', ['store_id'])) {
                    Schema::table('store_inventory', function (Blueprint $table) {
                        $table->index('store_id', 'store_inventory_store_idx');
                    });
                }

                if (! Schema::hasIndex('store_inventory', ['product_id'])) {
                    Schema::table('store_inventory', function (Blueprint $table) {
                        $table->index('product_id', 'store_inventory_product_idx');
                    });
                }
            }

            Schema::table('store_inventory', function (Blueprint $table) {
                $table->dropUnique('store_inventory_store_product_unique');
            });
        }
    }
};
