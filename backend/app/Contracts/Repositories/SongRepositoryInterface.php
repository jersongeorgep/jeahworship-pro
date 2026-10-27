<?php

namespace App\Contracts\Repositories;

use App\Models\JeahChapter;
use Illuminate\Pagination\LengthAwarePaginator;

interface SongRepositoryInterface extends RepositoryInterface
{
    /**
     * @return LengthAwarePaginator<JeahChapter>
     */
    public function paginateWithRelations(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findWithRelations(int $id): JeahChapter;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function countsByBook(int $limit = 10): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function countsByCategory(): array;

    public function nextNumber(int $bookId): int;
}
