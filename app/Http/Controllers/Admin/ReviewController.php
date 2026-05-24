<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviewService) {}

    public function index(): View
    {
        $this->authorize('viewAny', Review::class);

        $reviews = Review::query()
            ->with(['user', 'product'])
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('admin.reviews.index', compact('reviews'));
    }

    public function hide(Review $review): RedirectResponse
    {
        $this->authorize('moderate', $review);

        $this->reviewService->hide($review);

        return redirect()
            ->route('admin.reviews.index')
            ->with('review.hidden', __('Review hidden from public view.'));
    }

    public function unhide(Review $review): RedirectResponse
    {
        $this->authorize('moderate', $review);

        $this->reviewService->unhide($review);

        return redirect()
            ->route('admin.reviews.index')
            ->with('review.restored', __('Review restored to public view.'));
    }
}
