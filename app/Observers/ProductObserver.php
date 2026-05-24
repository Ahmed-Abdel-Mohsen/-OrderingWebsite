<?php

namespace App\Observers;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class ProductObserver
{
    public function saved(Product $product): void
    {
        $this->clearCaches($product);
    }

    public function deleted(Product $product): void
    {
        $this->clearCaches($product);
    }

    private function clearCaches(Product $product): void
    {
        Cache::forget('menu.index');
        Cache::forget("product.{$product->id}.rating");
    }
}
