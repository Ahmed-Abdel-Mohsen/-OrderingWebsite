<?php

namespace Database\Seeders;

use App\Models\Category;
use Database\Seeders\Support\MenuImageHelper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Appetisers',
            'Burgers & Sandwiches',
            'Mains',
            'Desserts',
            'Drinks',
        ];

        foreach ($categories as $name) {
            $imagePath = MenuImageHelper::publish(
                MenuImageHelper::categoryAsset($name),
                'images/categories'
            );

            Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'is_active' => true,
                    'image_path' => $imagePath,
                ]
            );
        }

        Cache::forget('menu.index');
    }
}
