<?php

namespace App\Contracts\Repositories;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface MemberRepositoryInterface extends RepositoryInterface
{
    /**
     * Paginate app members with admin filters (status, verification, search).
     *
     * @return LengthAwarePaginator<User>
     */
    public function paginateMembers(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Aggregate counts for the member dashboard.
     *
     * @return array<string, int>
     */
    public function stats(): array;

    public function findMember(int $id): User;
}
