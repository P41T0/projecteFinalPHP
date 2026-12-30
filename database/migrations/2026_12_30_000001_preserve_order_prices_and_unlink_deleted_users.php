<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateLines = DB::table('order_lines')
            ->select('order_id', 'product_id')
            ->groupBy('order_id', 'product_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateLines) {
            throw new RuntimeException('Resolve duplicate order lines before migrating order prices.');
        }

        $duplicateCarts = DB::table('orders')
            ->select('user_id')
            ->where('is_open', true)
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();
        if ($duplicateCarts) {
            throw new RuntimeException('Resolve users with multiple open carts before migrating order prices.');
        }

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price', 18, 2)->change();
        });

        // SQLite retains the original numeric values when changing column affinity.
        DB::table('products')->update(['price' => DB::raw('ROUND(price, 2)')]);

        Schema::table('order_lines', function (Blueprint $table) {
            $table->decimal('unit_price', 18, 2)->nullable();
            $table->unique(['order_id', 'product_id']);
        });

        $grammar = DB::connection()->getQueryGrammar();
        $productTable = $grammar->wrapTable('products');
        $productId = $grammar->wrap('products.id');
        $lineProductId = $grammar->wrap('order_lines.product_id');
        $price = $grammar->wrap('products.price');
        DB::table('order_lines')
            ->whereIn('order_id', DB::table('orders')->select('id')->where('is_open', false))
            ->update(['unit_price' => DB::raw("(SELECT {$price} FROM {$productTable} WHERE {$productId} = {$lineProductId})")]);

        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('orders')->whereNull('user_id')->exists()
            || DB::table('order_lines')->whereNotNull('unit_price')->exists()) {
            throw new RuntimeException('Restore a backup to roll back unlinked orders or saved order prices.');
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('user_id')->nullable(false)->change();
        });

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)
            && ! Schema::hasIndex('order_lines', ['order_id'])) {
            Schema::table('order_lines', function (Blueprint $table) {
                $table->index('order_id');
            });
        }

        Schema::table('order_lines', function (Blueprint $table) {
            $table->dropUnique(['order_id', 'product_id']);
            $table->dropColumn('unit_price');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->float('price')->change();
        });
    }
};
