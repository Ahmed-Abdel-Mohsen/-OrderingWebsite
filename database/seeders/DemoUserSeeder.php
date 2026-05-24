<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $demos = [
            ['name' => 'Demo Customer', 'email' => 'customer@demo.com', 'role' => 'customer'],
            ['name' => 'Demo Admin', 'email' => 'admin@demo.com', 'role' => 'admin'],
            ['name' => 'Demo Kitchen', 'email' => 'kitchen@demo.com', 'role' => 'kitchen'],
            ['name' => 'Demo Delivery', 'email' => 'delivery@demo.com', 'role' => 'delivery'],
        ];

        foreach ($demos as $demo) {
            $user = User::firstOrCreate(
                ['email' => $demo['email']],
                [
                    'name' => $demo['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$demo['role']]);
        }
    }
}
