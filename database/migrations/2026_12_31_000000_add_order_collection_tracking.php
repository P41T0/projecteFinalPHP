<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('collected_at')->nullable();
            $table->index(['is_open', 'collected_at', 'created_at'], 'orders_pending_collection_idx');
        });
    }

    public function down(): void
    {
        if (DB::table('orders')->whereNotNull('collected_at')->exists()) {
            throw new RuntimeException('Restore a backup to roll back recorded order collections.');
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_pending_collection_idx');
            $table->dropColumn('collected_at');
        });
    }
};
