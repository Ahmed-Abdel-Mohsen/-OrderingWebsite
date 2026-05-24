<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function updateRole(User $user, string $role): User
    {
        if ($user->hasRole('admin') && $role !== 'admin' && User::role('admin')->count() <= 1) {
            throw ValidationException::withMessages([
                'role' => __('Cannot remove the last admin account.'),
            ]);
        }

        $user->syncRoles([$role]);

        return $user->fresh();
    }
}
