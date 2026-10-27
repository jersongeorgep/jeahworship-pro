<?php

namespace App\Contracts\Repositories;

use App\Models\JeahBook;
use Illuminate\Pagination\LengthAwarePaginator;

interface SongbookRepositoryInterface extends RepositoryInterface
{
    /**
     * @return LengthAwarePaginator<JeahBook>
     */
    public function paginateWithRelations(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findWithRelations(int $id): JeahBook;

    /**
     * Books for dropdowns.
     *
     * @return array<int, array<string, mixed>>
     */
    public function options(): array;
}
