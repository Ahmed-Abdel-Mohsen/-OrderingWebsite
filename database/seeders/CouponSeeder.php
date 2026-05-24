<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::query()->updateOrCreate(
            ['code' => 'WELCOME10'],
            [
                'discount_type' => 'percentage',
                'value' => 10,
                'expires_at' => now()->addMonths(3),
                'usage_limit' => 100,
                'times_used' => 0,
                'is_active' => true,
            ]
        );

        Coupon::query()->updateOrCreate(
            ['code' => 'FLAT5'],
            [
                'discount_type' => 'fixed',
                'value' => 5,
                'expires_at' => now()->addMonth(),
                'usage_limit' => 50,
                'times_used' => 0,
                'is_active' => true,
            ]
        );

        Coupon::query()->updateOrCreate(
            ['code' => 'EXPIRED'],
            [
                'discount_type' => 'percentage',
                'value' => 15,
                'expires_at' => now()->subDay(),
                'usage_limit' => null,
                'times_used' => 0,
                'is_active' => true,
            ]
        );

        Coupon::query()->updateOrCreate(
            ['code' => 'INACTIVE'],
            [
                'discount_type' => 'fixed',
                'value' => 3,
                'expires_at' => null,
                'usage_limit' => null,
                'times_used' => 0,
                'is_active' => false,
            ]
        );
    }
}
