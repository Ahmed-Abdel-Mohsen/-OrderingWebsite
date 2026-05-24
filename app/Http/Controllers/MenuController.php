<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ReviewService;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(private ReviewService $reviewService) {}

    public function index(): View
    {
        $categories = Cache::remember('menu.index', 300, fn () => Category::active()
            ->with(['products' => fn ($query) => $query->available()->orderBy('name')])
            ->orderBy('name')
            ->get());

        return view('menu.index', compact('categories'));
    }

    public function show(Product $product): View
    {
        $product->load('category');

        $averageRating = $this->reviewService->getAverageRating($product->id);
        $reviews = $product->visibleReviews()
            ->with('user')
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('menu.show', compact('product', 'averageRating', 'reviews'));
    }
}
