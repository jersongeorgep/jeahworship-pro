<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Contracts\Repositories\RoleRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    private const PROTECTED = ['admin', 'super-admin'];

    public function __construct(private readonly RoleRepositoryInterface $roles)
    {
    }

    public function index(Request $request)
    {
        $paginator = $this->roles->paginateWithPermissions(
            (int) $request->query('per_page', config('admin.per_page.default', 15))
        );

        $paginator->getCollection()->transform(fn ($role) => $this->present($role));

        return response()->json($paginator);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        $role = $this->roles->createWithPermissions($data);

        return response()->json($this->present($role), 201);
    }

    public function show(int $id)
    {
        return response()->json($this->present($this->roles->findOrFail($id)->load('permissions:id,name,guard_name')));
    }

    public function update(Request $request, int $id)
    {
        $role = $this->roles->findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255|unique:roles,name,'.$role->id,
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        return response()->json($this->present($this->roles->updateWithPermissions($role, $data)));
    }

    public function destroy(Request $request, int $id)
    {
        $role = $this->roles->findOrFail($id);

        if (in_array($role->name, self::PROTECTED, true)) {
            return response()->json([
                'message' => "The [{$role->name}] role is protected and cannot be deleted.",
            ], 422);
        }

        if ($request->user()->hasRole($role->name)) {
            return response()->json([
                'message' => 'You are assigned to this role and cannot delete it.',
            ], 422);
        }

        DB::table(config('permission.table_names.model_has_roles'))
            ->where((config('permission.column_names.role_pivot_key') ?: 'role_id'), $role->id)
            ->delete();
        $role->permissions()->detach();
        DB::table(config('permission.table_names.roles'))
            ->where('id', $role->id)
            ->delete();

        return response()->json(['message' => 'Role deleted successfully.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function present($role): array
    {
        $role->loadMissing('permissions:id,name,guard_name');

        $usersCount = $role->users_count
            ?? DB::table(config('permission.table_names.model_has_roles'))
                ->where((config('permission.column_names.role_pivot_key') ?: 'role_id'), $role->id)
                ->count();

        return [
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'users_count' => (int) $usersCount,
            'permissions' => $role->permissions->pluck('name')->values()->all(),
            'created_at' => $role->created_at?->toIso8601String(),
        ];
    }
}
