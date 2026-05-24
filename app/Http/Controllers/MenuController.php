<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        $categories = Cache::remember('menu.index', 60, fn () => Category::active()
            ->with(['products' => fn ($query) => $query->available()->orderBy('name')])
            ->orderBy('name')
            ->get());

        return view('menu.index', compact('categories'));
    }

    public function show(Product $product): View
    {
        $product->load('category');

        return view('menu.show', compact('product'));
    }
}
