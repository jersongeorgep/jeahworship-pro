<?php

namespace App\Contracts\Repositories;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface extends RepositoryInterface
{
    /**
     * @return LengthAwarePaginator<User>
     */
    public function paginateWithRoles(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function createWithRoles(array $data): User;

    public function updateWithRoles(User $user, array $data): User;

    /**
     * @param  array<int, string>  $roles
     */
    public function syncRoles(User $user, array $roles): void;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function countsByRole(): array;

    public function countNewSince(string $date): int;
}
