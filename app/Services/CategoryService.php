<?php

namespace App\Services;

use App\Exceptions\CannotDeleteCategoryException;
use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategoryService
{
    public function create(array $data): Category
    {
        $category = new Category([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'is_active' => $data['is_active'] ?? true,
        ]);

        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $category->image_path = $data['image']->store('images/categories', 'public');
        }

        $category->save();

        Cache::forget('menu.index');

        return $category;
    }

    public function update(Category $category, array $data): Category
    {
        $category->name = $data['name'];
        $category->slug = Str::slug($data['name']);
        $category->is_active = $data['is_active'] ?? false;

        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            if ($category->image_path) {
                Storage::disk('public')->delete($category->image_path);
            }

            $category->image_path = $data['image']->store('images/categories', 'public');
        }

        $category->save();

        Cache::forget('menu.index');

        return $category;
    }

    public function delete(Category $category): void
    {
        if ($category->products()->exists()) {
            throw new CannotDeleteCategoryException;
        }

        if ($category->image_path) {
            Storage::disk('public')->delete($category->image_path);
        }

        $category->delete();

        Cache::forget('menu.index');
    }

    public function toggleActive(Category $category): Category
    {
        $category->is_active = ! $category->is_active;
        $category->save();

        Cache::forget('menu.index');

        return $category;
    }
}
