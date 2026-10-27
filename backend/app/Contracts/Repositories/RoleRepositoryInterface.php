<?php

namespace App\Contracts\Repositories;

use Spatie\Permission\Models\Role;

interface RoleRepositoryInterface extends RepositoryInterface
{
    /**
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator<Role>
     */
    public function paginateWithPermissions(int $perPage = 15): \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    public function createWithPermissions(array $data): Role;

    public function updateWithPermissions(Role $role, array $data): Role;

    public function userCounts(): array;
}
