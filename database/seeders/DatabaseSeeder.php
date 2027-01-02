<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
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
        DB::transaction(fn () => $this->seedData());
    }

    private function seedData(): void
    {
        $users = User::factory(10)->create();
        $phoneSectionId = (string) Str::uuid7();
        $computerSectionId = (string) Str::uuid7();
        $productIds = [(string) Str::uuid7(), (string) Str::uuid7(), (string) Str::uuid7(), (string) Str::uuid7()];
        $storeIds = [(string) Str::uuid7(), (string) Str::uuid7(), (string) Str::uuid7()];
        $orderIds = [(string) Str::uuid7(), (string) Str::uuid7()];

        DB::table('users')->insert([
            ['id' => (string) Str::uuid7(), 'name' => 'Pau', 'email' => 'pau.tort@uvic.cat', 'email_verified_at' => now(), 'password' => bcrypt('provapag.123456'), 'admin' => true],
            ['id' => (string) Str::uuid7(), 'name' => 'Usuari Admin', 'email' => 'usuariadministrador@p41t.com', 'email_verified_at' => now(), 'password' => bcrypt('UsuariAdmin.1234'), 'admin' => true],
        ]);
        DB::table('sections')->insert([
            ['id' => $phoneSectionId, 'name_ca' => 'Telefonia mòbil', 'name_es' => 'Telefonía móvil', 'name_en' => 'Mobile telephony', 'description_ca' => 'Telèfons mòbils, smartwatches, auriculars i altres accessoris', 'description_es' => 'Teléfonos móviles, smartwatches, auriculares y otros accesorios', 'description_en' => 'Mobile phones, smartwatches, headphones, and other accessories', 'is_visible' => true],
            ['id' => $computerSectionId, 'name_ca' => 'Ordinadors', 'name_es' => 'Ordenadores', 'name_en' => 'Computers', 'description_ca' => 'Ordinadors portàtils i accessoris', 'description_es' => 'Ordenadores portátiles y accesorios', 'description_en' => 'Laptops and accessories', 'is_visible' => true],
        ]);
        DB::table('products')->insert([
            ['id' => $productIds[0], 'name_ca' => 'IPhone 15', 'name_es' => 'IPhone 15', 'name_en' => 'IPhone 15', 'description_ca' => 'Telèfon mòbil', 'description_es' => 'Teléfono móvil', 'description_en' => 'Mobile phone', 'image' => 'iPhone15_black.webp', 'price' => '1499.99', 'is_visible' => true, 'section_id' => $phoneSectionId],
            ['id' => $productIds[1], 'name_ca' => 'Google Pixel 8', 'name_es' => 'Google Pixel 8', 'name_en' => 'Google Pixel 8', 'description_ca' => 'Telèfon mòbil', 'description_es' => 'Teléfono móvil', 'description_en' => 'Mobile phone', 'image' => 'google_pixel_8_5g_rosa_Frontback.webp', 'price' => '899.99', 'is_visible' => true, 'section_id' => $phoneSectionId],
            ['id' => $productIds[2], 'name_ca' => 'ASUS TUF GAMING', 'name_es' => 'ASUS TUF GAMING', 'name_en' => 'ASUS TUF GAMING', 'description_ca' => 'Ordinador portàtil', 'description_es' => 'Ordenador portátil', 'description_en' => 'Gaming laptop', 'image' => 'audio_pd.png', 'price' => '1299.99', 'is_visible' => true, 'section_id' => $computerSectionId],
            ['id' => $productIds[3], 'name_ca' => 'Chromebook', 'name_es' => 'Chromebook', 'name_en' => 'Chromebook', 'description_ca' => 'Ordinador portàtil', 'description_es' => 'Ordenador portátil', 'description_en' => 'Laptop computer', 'image' => 'lenovo-laptop-lenovo-500e-gen3-hero.webp', 'price' => '399.99', 'is_visible' => true, 'section_id' => $computerSectionId],
        ]);
        DB::table('stores')->insert([
            ['id' => $storeIds[0], 'town' => 'Roda de Ter', 'address' => 'Carrer Nou, nº 25', 'phone' => '938256145', 'email' => 'botigaroda@botiga.cat'],
            ['id' => $storeIds[1], 'town' => 'Vic', 'address' => 'Plaça Major, nº 10', 'phone' => '938542662', 'email' => 'botigavic@botiga.cat'],
            ['id' => $storeIds[2], 'town' => 'Manlleu', 'address' => 'Plaça Fra Bernardí, nº 1', 'phone' => '938234512', 'email' => 'botigamanlleu@botiga.cat'],
        ]);
        DB::table('orders')->insert([
            ['id' => $orderIds[0], 'store_id' => $storeIds[0], 'user_id' => $users[0]->id],
            ['id' => $orderIds[1], 'store_id' => $storeIds[1], 'user_id' => $users[2]->id],
        ]);
        DB::table('store_inventory')->insert([
            ['id' => (string) Str::uuid7(), 'store_id' => $storeIds[0], 'product_id' => $productIds[0], 'quantity' => 3],
            ['id' => (string) Str::uuid7(), 'store_id' => $storeIds[1], 'product_id' => $productIds[0], 'quantity' => 8],
            ['id' => (string) Str::uuid7(), 'store_id' => $storeIds[2], 'product_id' => $productIds[0], 'quantity' => 0],
            ['id' => (string) Str::uuid7(), 'store_id' => $storeIds[0], 'product_id' => $productIds[2], 'quantity' => 5],
            ['id' => (string) Str::uuid7(), 'store_id' => $storeIds[1], 'product_id' => $productIds[2], 'quantity' => 0],
            ['id' => (string) Str::uuid7(), 'store_id' => $storeIds[2], 'product_id' => $productIds[2], 'quantity' => 0],
            ['id' => (string) Str::uuid7(), 'store_id' => $storeIds[0], 'product_id' => $productIds[1], 'quantity' => 0],
            ['id' => (string) Str::uuid7(), 'store_id' => $storeIds[1], 'product_id' => $productIds[1], 'quantity' => 0],
            ['id' => (string) Str::uuid7(), 'store_id' => $storeIds[2], 'product_id' => $productIds[1], 'quantity' => 4],
            ['id' => (string) Str::uuid7(), 'store_id' => $storeIds[0], 'product_id' => $productIds[3], 'quantity' => 0],
            ['id' => (string) Str::uuid7(), 'store_id' => $storeIds[1], 'product_id' => $productIds[3], 'quantity' => 6],
            ['id' => (string) Str::uuid7(), 'store_id' => $storeIds[2], 'product_id' => $productIds[3], 'quantity' => 0],
        ]);
        DB::table('order_lines')->insert([
            ['id' => (string) Str::uuid7(), 'order_id' => $orderIds[0], 'product_id' => $productIds[0], 'quantity' => 4],
            ['id' => (string) Str::uuid7(), 'order_id' => $orderIds[0], 'product_id' => $productIds[2], 'quantity' => 6],
            ['id' => (string) Str::uuid7(), 'order_id' => $orderIds[1], 'product_id' => $productIds[0], 'quantity' => 2],
            ['id' => (string) Str::uuid7(), 'order_id' => $orderIds[1], 'product_id' => $productIds[3], 'quantity' => 8],
        ]);
    }
}
