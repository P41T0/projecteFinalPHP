<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('path');
            $table->string('small_path')->nullable();
            $table->string('large_path')->nullable();
            // Position 0 is the main image.
            $table->unsignedTinyInteger('position')->default(0);
            $table->index(['product_id', 'position']);
        });

        $images = DB::table('products')->whereNotNull('image')->where('image', '!=', '')->pluck('image', 'id');
        foreach ($images as $productId => $path) {
            DB::table('product_images')->insert([
                'id' => (string) Str::uuid7(),
                'product_id' => $productId,
                'path' => $path,
                'large_path' => $this->existingVariant((string) $path),
                'position' => 0,
            ]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('image');
        });
    }

    public function down(): void
    {
        $hasMultipleImages = DB::table('product_images')
            ->select('product_id')
            ->groupBy('product_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasMultipleImages) {
            throw new LogicException('Rollback would lose additional product images. Remove them or restore a backup.');
        }

        Schema::table('products', function (Blueprint $table) {
            $table->string('image')->nullable();
        });

        foreach (DB::table('product_images')->pluck('path', 'product_id') as $productId => $path) {
            DB::table('products')->where('id', $productId)->update(['image' => $path]);
        }

        Schema::drop('product_images');
    }

    /** Reuse the resized copy that earlier releases generated next to the original. */
    private function existingVariant(string $path): ?string
    {
        foreach (['avif', 'webp'] as $format) {
            $variant = pathinfo($path, PATHINFO_FILENAME).'.'.$format;
            if ($variant !== $path && Storage::disk('public')->exists($variant)) {
                return $variant;
            }
        }

        return null;
    }
};
