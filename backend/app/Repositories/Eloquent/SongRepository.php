<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Repository;

use App\Contracts\Repositories\SongRepositoryInterface;
use App\Models\JeahChapter;
use Illuminate\Pagination\LengthAwarePaginator;

class SongRepository extends Repository implements SongRepositoryInterface
{
    protected function modelClass(): string
    {
        return JeahChapter::class;
    }

    public function paginateWithRelations(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $search = $filters['search'] ?? null;
        $bookId = $filters['book_id'] ?? null;
        $languageId = $filters['language_id'] ?? null;
        $categoryId = $filters['category_id'] ?? null;
        $status = $filters['status'] ?? null;
        $hasTranslations = $filters['has_translations'] ?? null;

        return $this->newQuery()
            ->with([
                'book:id,books_name,cate_id,category_id',
                'book.language:id,cate_name',
                'book.category:id,name',
            ])
            ->withCount('translations')
            ->when(filled($search), function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('chapter_title', 'like', "%{$search}%")
                        ->orWhere('chapter', 'like', "%{$search}%");
                });
            })
            ->when(filled($bookId), fn ($query) => $query->where('book_id', (int) $bookId))
            ->when(filled($languageId), fn ($query) => $query->whereHas('book', fn ($q) => $q->where('cate_id', (int) $languageId)))
            ->when(filled($categoryId), fn ($query) => $query->whereHas('book', fn ($q) => $q->where('category_id', (int) $categoryId)))
            ->when(filled($status), fn ($query) => $query->where('status', filter_var($status, FILTER_VALIDATE_BOOLEAN) ? 1 : 0))
            ->when(filled($hasTranslations), function ($query) use ($hasTranslations) {
                filter_var($hasTranslations, FILTER_VALIDATE_BOOLEAN)
                    ? $query->whereHas('translations')
                    : $query->doesntHave('translations');
            })
            ->orderBy($filters['sort'] ?? 'id', $filters['direction'] ?? 'desc')
            ->paginate($perPage)
            ->appends($filters);
    }

    public function findWithRelations(int $id): JeahChapter
    {
        return $this->newQuery()
            ->with([
                'book:id,books_name,cate_id,category_id',
                'book.language:id,cate_name',
                'book.category:id,name',
                'translations' => fn ($query) => $query->orderBy('language_code')->orderBy('type'),
                'translations.generator:id,name',
            ])
            ->findOrFail($id);
    }

    public function countsByBook(int $limit = 10): array
    {
        return $this->newQuery()
            ->join('jeah_books', 'jeah_books.id', '=', 'jeah_chapters.book_id')
            ->selectRaw('jeah_books.books_name as label, COUNT(*) as total')
            ->groupBy('jeah_books.books_name')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'label' => $row->label,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    public function countsByCategory(): array
    {
        return $this->newQuery()
            ->join('jeah_books', 'jeah_books.id', '=', 'jeah_chapters.book_id')
            ->leftJoin('jeah_category', 'jeah_category.id', '=', 'jeah_books.cate_id')
            ->selectRaw('COALESCE(jeah_category.cate_name, "Uncategorized") as label, COUNT(*) as total')
            ->groupBy('label')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'label' => $row->label,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    public function nextNumber(int $bookId): int
    {
        return ((int) $this->newQuery()
            ->where('book_id', $bookId)
            ->max('chapter_number')) + 1;
    }
}
