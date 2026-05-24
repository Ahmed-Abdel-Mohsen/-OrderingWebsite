<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('customer');
    }

    public function moderate(User $user, Review $review): bool
    {
        return $user->hasRole('admin');
    }
}
