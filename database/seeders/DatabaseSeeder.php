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
            AddressSeeder::class,
            OrderSeeder::class,

            // Stub — add after Module 7 (Coupons)
            // CouponSeeder::class,

            // Stub — add after Module 8 (Reviews)
            // ReviewSeeder::class,
        ]);
    }
}
