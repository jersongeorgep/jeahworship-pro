<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Repository;

use App\Contracts\Repositories\SongbookRepositoryInterface;
use App\Models\JeahBook;
use Illuminate\Pagination\LengthAwarePaginator;

class SongbookRepository extends Repository implements SongbookRepositoryInterface
{
    protected function modelClass(): string
    {
        return JeahBook::class;
    }

    public function paginateWithRelations(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->newQuery()
            ->with(['language:id,cate_name', 'category:id,name,icon'])
            ->withCount('chapters')
            ->when($filters['search'] ?? '', function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('books_name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when(($filters['language_id'] ?? '') !== '', fn ($query, $id) => $query->where('cate_id', (int) $id))
            ->when(($filters['category_id'] ?? '') !== '', fn ($query, $id) => $query->where('category_id', (int) $id))
            ->when(($filters['status'] ?? '') !== '', fn ($query, $status) => $query->where('status', (int) $status))
            ->orderBy($filters['sort'] ?? 'id', $filters['direction'] ?? 'desc')
            ->paginate($perPage)
            ->appends($filters);
    }

    public function findWithRelations(int $id): JeahBook
    {
        return $this->newQuery()
            ->with(['language:id,cate_name', 'category:id,name,icon'])
            ->withCount('chapters')
            ->findOrFail($id);
    }

    public function options(): array
    {
        return $this->newQuery()
            ->orderBy('books_name')
            ->get(['id', 'books_name'])
            ->map(fn ($book) => ['id' => $book->id, 'name' => $book->books_name])
            ->all();
    }
}
