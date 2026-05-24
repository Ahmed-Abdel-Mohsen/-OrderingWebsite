<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Seeder;

class AddressSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::where('email', 'customer@demo.com')->first();

        if (! $customer) {
            return;
        }

        Address::firstOrCreate(
            [
                'user_id' => $customer->id,
                'label' => 'Home',
            ],
            [
                'address' => '123 Demo Street',
                'city' => 'London',
                'phone' => '+441234567890',
            ]
        );
    }
}
