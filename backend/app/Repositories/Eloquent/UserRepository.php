<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Repository;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class UserRepository extends Repository implements UserRepositoryInterface
{
    protected function modelClass(): string
    {
        return User::class;
    }

    public function paginateWithRoles(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->newQuery()
            ->with('roles:id,name')
            ->when($filters['search'] ?? '', function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%");
                });
            })
            ->when($filters['role'] ?? '', fn ($query, $role) => $query->role($role))
            ->when(isset($filters['is_active']) && $filters['is_active'] !== '', function ($query, $active) {
                $query->where('is_active', filter_var($active, FILTER_VALIDATE_BOOLEAN));
            })
            ->withCount('roles')
            ->orderBy($filters['sort'] ?? 'id', $filters['direction'] ?? 'desc')
            ->paginate($perPage);
    }

    public function createWithRoles(array $data): User
    {
        return \DB::transaction(function () use ($data) {
            $roles = $data['roles'] ?? [];
            unset($data['roles']);

            if (! empty($data['password'])) {
                $data['password'] = \Hash::make($data['password']);
            }

            $user = $this->newQuery()->create($data);

            if ($roles) {
                $user->syncRoles($roles);
            }

            return $user->load('roles:id,name');
        });
    }

    public function updateWithRoles(User $user, array $data): User
    {
        return \DB::transaction(function () use ($user, $data) {
            $roles = $data['roles'] ?? null;
            unset($data['roles']);

            if (empty($data['password'])) {
                unset($data['password']);
            } else {
                $data['password'] = \Hash::make($data['password']);
            }

            $user->update($data);

            if (is_array($roles)) {
                $user->syncRoles($roles);
            }

            return $user->load('roles:id,name');
        });
    }

    public function syncRoles(User $user, array $roles): void
    {
        $user->syncRoles($roles);
    }

    public function countsByRole(): array
    {
        $counts = \Illuminate\Support\Facades\DB::table(config('permission.table_names.model_has_roles'))
            ->selectRaw('role_id, COUNT(*) as total')
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        return \Spatie\Permission\Models\Role::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($role) => [
                'role' => $role->name,
                'total' => (int) ($counts[$role->id] ?? 0),
            ])
            ->all();
    }

    public function countNewSince(string $date): int
    {
        return $this->newQuery()->where('created_at', '>=', $date)->count();
    }
}
