<?php

namespace App\Contracts\Repositories;

use Spatie\Permission\Models\Permission;

interface PermissionRepositoryInterface extends RepositoryInterface
{
    /**
     * Permissions grouped by module ("users" => ["users.view", ...]).
     *
     * @return array<string, array<int, Permission>>
     */
    public function grouped(): array;

    /**
     * @return array<int, string>
     */
    public function names(): array;
}
