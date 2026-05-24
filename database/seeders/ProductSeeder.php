<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\Support\MenuImageHelper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = Category::orderBy('name')->get()->keyBy('name');

        $products = [
            ['category' => 'Appetisers', 'name' => 'Garlic Bread', 'description' => 'Crispy garlic bread with herbs.', 'price' => 4.50, 'preparation_time' => 10, 'is_available' => true],
            ['category' => 'Appetisers', 'name' => 'Soup of the Day', 'description' => 'Chef\'s daily soup selection.', 'price' => 5.95, 'preparation_time' => 5, 'is_available' => true],
            ['category' => 'Appetisers', 'name' => 'Calamari', 'description' => 'Crispy fried calamari with lemon aioli.', 'price' => 8.50, 'preparation_time' => 12, 'is_available' => false],
            ['category' => 'Appetisers', 'name' => 'Bruschetta', 'description' => 'Toasted bread with tomato and basil.', 'price' => 6.25, 'preparation_time' => 8, 'is_available' => true],

            ['category' => 'Burgers & Sandwiches', 'name' => 'Classic Cheeseburger', 'description' => 'Beef patty, cheddar, lettuce, tomato.', 'price' => 12.95, 'preparation_time' => 15, 'is_available' => true],
            ['category' => 'Burgers & Sandwiches', 'name' => 'Chicken Club', 'description' => 'Grilled chicken, bacon, avocado, mayo.', 'price' => 11.50, 'preparation_time' => 14, 'is_available' => true],
            ['category' => 'Burgers & Sandwiches', 'name' => 'Veggie Wrap', 'description' => 'Roasted vegetables in a flour wrap.', 'price' => 9.95, 'preparation_time' => 10, 'is_available' => false],
            ['category' => 'Burgers & Sandwiches', 'name' => 'BBQ Pulled Pork Sandwich', 'description' => 'Slow-cooked pork with BBQ sauce.', 'price' => 13.50, 'preparation_time' => 12, 'is_available' => true],

            ['category' => 'Mains', 'name' => 'Grilled Salmon', 'description' => 'Atlantic salmon with seasonal vegetables.', 'price' => 18.50, 'preparation_time' => 20, 'is_available' => true],
            ['category' => 'Mains', 'name' => 'Steak Frites', 'description' => '8oz sirloin with hand-cut fries.', 'price' => 22.95, 'preparation_time' => 25, 'is_available' => true],
            ['category' => 'Mains', 'name' => 'Vegetable Curry', 'description' => 'Mixed vegetables in a mild coconut curry.', 'price' => 14.50, 'preparation_time' => 18, 'is_available' => false],
            ['category' => 'Mains', 'name' => 'Spaghetti Bolognese', 'description' => 'Classic beef ragu with parmesan.', 'price' => 13.95, 'preparation_time' => 15, 'is_available' => true],

            ['category' => 'Desserts', 'name' => 'Chocolate Brownie', 'description' => 'Warm brownie with vanilla ice cream.', 'price' => 6.95, 'preparation_time' => 5, 'is_available' => true],
            ['category' => 'Desserts', 'name' => 'Cheesecake', 'description' => 'New York style with berry compote.', 'price' => 7.50, 'preparation_time' => 5, 'is_available' => true],
            ['category' => 'Desserts', 'name' => 'Tiramisu', 'description' => 'Classic Italian coffee dessert.', 'price' => 7.25, 'preparation_time' => 5, 'is_available' => false],
            ['category' => 'Desserts', 'name' => 'Ice Cream Sundae', 'description' => 'Three scoops with toppings.', 'price' => 5.95, 'preparation_time' => 3, 'is_available' => true],

            ['category' => 'Drinks', 'name' => 'Fresh Orange Juice', 'description' => 'Freshly squeezed orange juice.', 'price' => 3.50, 'preparation_time' => 2, 'is_available' => true],
            ['category' => 'Drinks', 'name' => 'Espresso', 'description' => 'Double shot espresso.', 'price' => 2.75, 'preparation_time' => 3, 'is_available' => true],
            ['category' => 'Drinks', 'name' => 'Sparkling Water', 'description' => '500ml bottle.', 'price' => 2.50, 'preparation_time' => 1, 'is_available' => true],
            ['category' => 'Drinks', 'name' => 'House Red Wine', 'description' => '175ml glass of house red.', 'price' => 6.50, 'preparation_time' => 1, 'is_available' => false],
        ];

        foreach ($products as $item) {
            $imagePath = MenuImageHelper::publish(
                MenuImageHelper::productAsset($item['name']),
                'images/products'
            );

            Product::updateOrCreate(
                ['slug' => Str::slug($item['name'])],
                [
                    'category_id' => $categories[$item['category']]->id,
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'preparation_time' => $item['preparation_time'],
                    'is_available' => $item['is_available'],
                    'image_path' => $imagePath,
                ]
            );
        }

        Cache::forget('menu.index');
    }
}
