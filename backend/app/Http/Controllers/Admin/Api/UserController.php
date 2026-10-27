<?php

namespace App\Http\Controllers\Admin\Api;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly AuthService $auth,
    ) {
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'role' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'sort' => 'nullable|string|in:id,name,email,created_at',
            'direction' => 'nullable|string|in:asc,desc',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $paginator = $this->users->paginateWithRoles(
            $filters,
            (int) ($filters['per_page'] ?? config('admin.per_page.default', 15))
        );

        return response()->json($paginator);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'mobile' => 'nullable|string|max:30',
            'roles' => 'nullable|array',
            'roles.*' => 'string|exists:roles,name',
            'is_active' => 'nullable|boolean',
        ]);

        $user = $this->users->createWithRoles($data);

        return response()->json($this->auth->payload($user), 201);
    }

    public function show(Request $request, int $id)
    {
        $user = $this->users->findOrFail($id);
        $user->load(['roles:id,name,guard_name', 'profile']);

        return response()->json(array_merge($this->auth->payload($user), [
            'roles_count' => $user->roles->count(),
        ]));
    }

    public function update(Request $request, int $id)
    {
        $user = $this->users->findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|max:255|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'mobile' => 'nullable|string|max:30',
            'roles' => 'nullable|array',
            'roles.*' => 'string|exists:roles,name',
            'is_active' => 'nullable|boolean',
        ]);

        $user = $this->users->updateWithRoles($user, $data);

        return response()->json($this->auth->payload($user));
    }

    public function destroy(Request $request, int $id)
    {
        $user = $this->users->findOrFail($id);

        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'You cannot delete your own account.',
            ], 422);
        }

        $user->tokens()->delete();
        $this->users->delete($user);

        return response()->json(['message' => 'User deleted successfully.']);
    }

    public function syncRoles(Request $request, int $id)
    {
        $user = $this->users->findOrFail($id);

        $data = $request->validate([
            'roles' => 'required|array',
            'roles.*' => 'string|exists:roles,name',
        ]);

        $this->users->syncRoles($user, $data['roles']);

        return response()->json($this->auth->payload($user->refresh()));
    }
}
