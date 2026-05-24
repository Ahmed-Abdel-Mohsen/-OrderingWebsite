<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            DemoUserSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,

            // Stub — add after Module 4 (Customer / Addresses)
            // AddressSeeder::class,

            // Stub — add after Module 5 (Orders)
            // OrderSeeder::class,

            // Stub — add after Module 7 (Coupons)
            // CouponSeeder::class,

            // Stub — add after Module 8 (Reviews)
            // ReviewSeeder::class,
        ]);
    }
}
