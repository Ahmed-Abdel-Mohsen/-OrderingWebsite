<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private UserService $userService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()->orderBy('name');

        if ($request->filled('role')) {
            $query->role($request->input('role'));
        }

        $users = $query->paginate(15)->withQueryString();
        $roles = ['customer', 'admin', 'kitchen', 'delivery'];

        return view('admin.users.index', [
            'users' => $users,
            'filters' => ['role' => $request->input('role')],
            'roles' => $roles,
        ]);
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->loadCount('orders');
        $roles = ['customer', 'admin', 'kitchen', 'delivery'];

        return view('admin.users.show', compact('user', 'roles'));
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        try {
            $this->userService->updateRole($user, $request->validated('role'));
        } catch (ValidationException $exception) {
            return redirect()
                ->route('admin.users.show', $user)
                ->with('user.last_admin', $exception->errors()['role'][0] ?? __('Cannot update role.'));
        }

        return redirect()
            ->route('admin.users.show', $user)
            ->with('user.role_updated', __('User role updated successfully.'));
    }
}
