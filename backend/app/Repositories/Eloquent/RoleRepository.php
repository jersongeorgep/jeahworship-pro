<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Repository;

use App\Contracts\Repositories\RoleRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RoleRepository extends Repository implements RoleRepositoryInterface
{
    protected function modelClass(): string
    {
        return Role::class;
    }

    public function paginateWithPermissions(int $perPage = 15): LengthAwarePaginator
    {
        $paginator = $this->newQuery()
            ->with('permissions:id,name,guard_name')
            ->orderBy('name')
            ->paginate($perPage);

        $counts = $this->userCountsByRoleId();

        $paginator->getCollection()->transform(function (Role $role) use ($counts) {
            $role->setAttribute('users_count', $counts[$role->id] ?? 0);

            return $role;
        });

        return $paginator;
    }

    public function createWithPermissions(array $data): Role
    {
        $permissions = $data['permissions'] ?? [];
        unset($data['permissions']);

        $data['guard_name'] = $data['guard_name'] ?? config('admin.guard', 'api');

        $role = $this->newQuery()->create($data);

        if ($permissions) {
            $role->syncPermissions($permissions);
        }

        return $role->load('permissions:id,name,guard_name');
    }

    public function updateWithPermissions(Role $role, array $data): Role
    {
        $permissions = $data['permissions'] ?? null;
        unset($data['permissions']);

        $role->update($data);

        if (is_array($permissions)) {
            $role->syncPermissions($permissions);
        }

        return $role->load('permissions:id,name,guard_name');
    }

    public function userCounts(): array
    {
        $counts = $this->userCountsByRoleId();

        return $this->newQuery()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($role) => [
                'id' => $role->id,
                'name' => $role->name,
                'users_count' => (int) ($counts[$role->id] ?? 0),
            ])
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private function userCountsByRoleId(): array
    {
        return DB::table(config('permission.table_names.model_has_roles'))
            ->selectRaw('role_id, COUNT(*) as total')
            ->groupBy('role_id')
            ->pluck('total', 'role_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }
}
