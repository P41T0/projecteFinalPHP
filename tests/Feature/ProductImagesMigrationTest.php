<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

test('product image migration moves the single image into the gallery and reverses safely', function () {
    Storage::fake('public');
    Storage::disk('public')->put('photo.webp', 'variant');
    $original = DB::getDefaultConnection();
    $config = config("database.connections.{$original}");
    $config['prefix'] = 'product_images_'.strtolower(Str::random(8)).'_';
    if ($config['driver'] === 'sqlite') {
        $config['database'] = ':memory:';
    }

    config(['database.connections.product_images_test' => $config]);
    DB::setDefaultConnection('product_images_test');

    try {
        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('image')->nullable();
        });
        $withImage = (string) Str::uuid7();
        $withoutImage = (string) Str::uuid7();
        DB::table('products')->insert([
            ['id' => $withImage, 'image' => 'photo.png'],
            ['id' => $withoutImage, 'image' => null],
        ]);

        $migration = require database_path('migrations/2027_01_03_000000_create_product_images_table.php');
        $migration->up();

        expect(Schema::hasColumn('products', 'image'))->toBeFalse()
            ->and(DB::table('product_images')->count())->toBe(1);
        $image = DB::table('product_images')->first();
        expect($image->product_id)->toBe($withImage)
            ->and($image->path)->toBe('photo.png')
            ->and($image->large_path)->toBe('photo.webp')
            ->and((int) $image->position)->toBe(0)
            ->and(Str::isUuid($image->id, 7))->toBeTrue();

        DB::table('product_images')->insert([
            'id' => (string) Str::uuid7(), 'product_id' => $withImage, 'path' => 'extra.png', 'position' => 1,
        ]);
        expect(fn () => $migration->down())->toThrow(LogicException::class)
            ->and(Schema::hasTable('product_images'))->toBeTrue();

        DB::table('product_images')->where('path', 'extra.png')->delete();
        $migration->down();

        expect(Schema::hasTable('product_images'))->toBeFalse()
            ->and(DB::table('products')->where('id', $withImage)->value('image'))->toBe('photo.png')
            ->and(DB::table('products')->where('id', $withoutImage)->value('image'))->toBeNull();
    } finally {
        foreach (['product_images', 'products'] as $table) {
            Schema::dropIfExists($table);
        }
        DB::setDefaultConnection($original);
        DB::purge('product_images_test');
    }
});
