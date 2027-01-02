<?php

namespace Database\Seeders;

use App\Models\ProductImage;
use App\Models\User;
use App\Support\StorefrontCatalogCache;
use Database\Seeders\Demo\DemoCatalog;
use Database\Seeders\Demo\DemoIllustrator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DatabaseSeeder extends Seeder
{
    /** @var list<string> */
    private array $writtenFiles = [];

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Do not overwrite an existing demo database or a partially populated installation.
        foreach (['users', 'sections', 'products', 'stores', 'orders', 'store_inventory', 'order_lines'] as $table) {
            if (DB::table($table)->exists()) {
                $this->command?->info("Skipping demo seeding because the {$table} table already contains data.");

                return;
            }
        }

        // Seed all application data atomically so incomplete demo data is rolled back.
        $this->writtenFiles = [];
        try {
            DB::transaction(fn () => $this->seedData());
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($this->writtenFiles);

            throw $exception;
        }

        StorefrontCatalogCache::invalidate();
    }

    private function seedData(): void
    {
        $users = User::factory(10)->create();

        DB::table('users')->insert([
            ['id' => (string) Str::uuid7(), 'name' => 'Pau', 'email' => 'pau.tort@uvic.cat', 'email_verified_at' => now(), 'password' => bcrypt('provapag.123456'), 'admin' => true],
            ['id' => (string) Str::uuid7(), 'name' => 'Usuari Admin', 'email' => 'usuariadministrador@p41t.com', 'email_verified_at' => now(), 'password' => bcrypt('UsuariAdmin.1234'), 'admin' => true],
        ]);

        $storeIds = $this->seedStores();
        $productIds = $this->seedCatalog();
        $this->seedInventory($storeIds, $productIds);
        $this->seedOrders($users->modelKeys(), $storeIds, $productIds);
    }

    /** @return array<string, string> Store identifiers keyed by town */
    private function seedStores(): array
    {
        $stores = [];
        $storeIds = [];
        foreach (DemoCatalog::stores() as $store) {
            $storeIds[$store['town']] = (string) Str::uuid7();
            $stores[] = ['id' => $storeIds[$store['town']], ...$store];
        }
        DB::table('stores')->insert($stores);

        return $storeIds;
    }

    /** @return array<string, string> Product identifiers keyed by name */
    private function seedCatalog(): array
    {
        $illustrator = app(DemoIllustrator::class);
        $productIds = [];

        foreach (DemoCatalog::sections() as $sectionIndex => $section) {
            $sectionId = (string) Str::uuid7();
            DB::table('sections')->insert([
                'id' => $sectionId,
                'name_ca' => $section['name'][0],
                'name_es' => $section['name'][1],
                'name_en' => $section['name'][2],
                'description_ca' => $section['description'][0],
                'description_es' => $section['description'][1],
                'description_en' => $section['description'][2],
                'is_visible' => true,
            ]);

            foreach ($section['products'] as $productIndex => [$name, $price, $type]) {
                $productId = (string) Str::uuid7();
                $productIds[$name] = $productId;
                DB::table('products')->insert([
                    'id' => $productId,
                    'name_ca' => $name,
                    'name_es' => $name,
                    'name_en' => $name,
                    'description_ca' => $section['types'][$type][0],
                    'description_es' => $section['types'][$type][1],
                    'description_en' => $section['types'][$type][2],
                    'price' => $price,
                    'is_visible' => true,
                    'section_id' => $sectionId,
                ]);
                $this->seedImages($illustrator, $productId, $section['kind'], $sectionIndex + $productIndex, 3 + $productIndex % 3);
            }
        }

        return $productIds;
    }

    private function seedImages(DemoIllustrator $illustrator, string $productId, string $kind, int $color, int $count): void
    {
        $images = [];
        for ($position = 0; $position < $count; $position++) {
            $illustration = $illustrator->render($kind, $color, $position);
            $path = Str::uuid7().'.webp';
            $smallPath = ProductImage::variantPath($path, 'small');
            $this->writeFile($path, $illustration['large']);
            $this->writeFile($smallPath, $illustration['small']);
            // The illustration already has gallery dimensions, so it doubles as the large variant.
            $images[] = [
                'id' => (string) Str::uuid7(),
                'product_id' => $productId,
                'path' => $path,
                'small_path' => $smallPath,
                'large_path' => $path,
                'position' => $position,
            ];
        }
        DB::table('product_images')->insert($images);
    }

    private function writeFile(string $path, string $contents): void
    {
        $this->writtenFiles[] = $path;
        if (! Storage::disk('public')->put($path, $contents)) {
            throw new RuntimeException("Unable to store the demo image {$path}.");
        }
    }

    /**
     * @param  array<string, string>  $storeIds
     * @param  array<string, string>  $productIds
     */
    private function seedInventory(array $storeIds, array $productIds): void
    {
        // Known quantities that the documented browser workflows rely on.
        $fixed = [
            'IPhone 15' => ['Roda de Ter' => 3, 'Vic' => 8, 'Manlleu' => 0],
            'Google Pixel 8' => ['Roda de Ter' => 0, 'Vic' => 0, 'Manlleu' => 4],
            'ASUS TUF GAMING' => ['Roda de Ter' => 5, 'Vic' => 0, 'Manlleu' => 0],
            'Chromebook' => ['Roda de Ter' => 0, 'Vic' => 6, 'Manlleu' => 0],
        ];

        $inventory = [];
        foreach ($productIds as $name => $productId) {
            foreach ($storeIds as $town => $storeId) {
                $inventory[] = [
                    'id' => (string) Str::uuid7(),
                    'store_id' => $storeId,
                    'product_id' => $productId,
                    // Deterministic spread with roughly one store in four out of stock.
                    'quantity' => $fixed[$name][$town] ?? max(0, crc32("{$name}|{$town}") % 16 - 3),
                ];
            }
        }
        foreach (array_chunk($inventory, 500) as $chunk) {
            DB::table('store_inventory')->insert($chunk);
        }
    }

    /**
     * @param  array<int, int|string>  $userIds
     * @param  array<string, string>  $storeIds
     * @param  array<string, string>  $productIds
     */
    private function seedOrders(array $userIds, array $storeIds, array $productIds): void
    {
        $orders = [
            ['user_id' => $userIds[0], 'store_id' => $storeIds['Roda de Ter'], 'lines' => ['IPhone 15' => 4, 'ASUS TUF GAMING' => 6]],
            ['user_id' => $userIds[2], 'store_id' => $storeIds['Vic'], 'lines' => ['IPhone 15' => 2, 'Chromebook' => 8]],
        ];

        foreach ($orders as $order) {
            $orderId = (string) Str::uuid7();
            DB::table('orders')->insert(['id' => $orderId, 'store_id' => $order['store_id'], 'user_id' => $order['user_id']]);
            foreach ($order['lines'] as $name => $quantity) {
                DB::table('order_lines')->insert([
                    'id' => (string) Str::uuid7(),
                    'order_id' => $orderId,
                    'product_id' => $productIds[$name],
                    'quantity' => $quantity,
                ]);
            }
        }
    }
}
