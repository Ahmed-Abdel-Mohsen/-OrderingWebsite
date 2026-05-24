<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductService
{
    public function create(array $data): Product
    {
        $product = new Product([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'preparation_time' => $data['preparation_time'] ?? null,
            'is_available' => $data['is_available'] ?? true,
        ]);

        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $product->image_path = $data['image']->store('images/products', 'public');
        }

        $product->save();

        Cache::forget('menu.index');

        return $product;
    }

    public function update(Product $product, array $data): Product
    {
        $product->category_id = $data['category_id'];
        $product->name = $data['name'];
        $product->slug = $this->uniqueSlug($data['name'], $product->id);
        $product->description = $data['description'] ?? null;
        $product->price = $data['price'];
        $product->preparation_time = $data['preparation_time'] ?? null;
        $product->is_available = $data['is_available'] ?? false;

        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }

            $product->image_path = $data['image']->store('images/products', 'public');
        }

        $product->save();

        Cache::forget('menu.index');

        return $product;
    }

    public function delete(Product $product): void
    {
        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }

        $product->delete();

        Cache::forget('menu.index');
    }

    public function toggleAvailability(Product $product): Product
    {
        $product->is_available = ! $product->is_available;
        $product->save();

        Cache::forget('menu.index');

        return $product;
    }

    private function uniqueSlug(string $name, ?int $excludeId = null): string
    {
        $slug = Str::slug($name);
        $original = $slug;
        $counter = 2;

        while ($this->slugExists($slug, $excludeId)) {
            $slug = $original.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $query = Product::where('slug', $slug);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }
}
