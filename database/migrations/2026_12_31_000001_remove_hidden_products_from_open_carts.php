<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('order_lines')
            ->whereIn('order_id', DB::table('orders')->select('id')->where('is_open', true))
            ->whereIn('product_id', DB::table('products')
                ->join('sections', 'products.section_id', '=', 'sections.id')
                ->where(fn ($query) => $query->where('products.is_visible', false)->orWhere('sections.is_visible', false))
                ->select('products.id'))
            ->delete();
    }

    public function down(): void
    {
        throw new RuntimeException('Restore a backup to recover cart lines removed by the hidden product migration.');
    }
};
