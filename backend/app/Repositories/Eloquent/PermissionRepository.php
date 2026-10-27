<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Repository;

use App\Contracts\Repositories\PermissionRepositoryInterface;
use Spatie\Permission\Models\Permission;

class PermissionRepository extends Repository implements PermissionRepositoryInterface
{
    protected function modelClass(): string
    {
        return Permission::class;
    }

    public function grouped(): array
    {
        return $this->newQuery()
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Permission $permission) => explode('.', $permission->name)[0] ?? 'general')
            ->map(fn ($permissions) => $permissions->values()->all())
            ->all();
    }

    public function names(): array
    {
        return $this->newQuery()->orderBy('name')->pluck('name')->all();
    }
}
