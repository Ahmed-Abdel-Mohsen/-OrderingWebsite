<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreReviewRequest;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviewService) {}

    public function store(StoreReviewRequest $request): RedirectResponse
    {
        $this->authorize('create', \App\Models\Review::class);

        try {
            $this->reviewService->createOrUpdate($request->user(), $request->validated());
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first() ?? __('Unable to submit review.');

            return back()->with('review.ineligible', $message);
        }

        return back()->with('review.submitted', __('Thank you for your review!'));
    }
}
