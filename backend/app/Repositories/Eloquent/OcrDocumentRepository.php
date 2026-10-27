<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Repository;

use App\Contracts\Repositories\OcrDocumentRepositoryInterface;
use App\Models\OcrDocument;
use Illuminate\Pagination\LengthAwarePaginator;

class OcrDocumentRepository extends Repository implements OcrDocumentRepositoryInterface
{
    protected function modelClass(): string
    {
        return OcrDocument::class;
    }

    public function paginateWithUser(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->newQuery()
            ->with('user:id,name,email')
            ->when($filters['search'] ?? '', function ($query, $search) {
                $query->where('original_name', 'like', "%{$search}%");
            })
            ->when(($filters['status'] ?? '') !== '', fn ($query, $status) => $query->where('status', $status))
            ->when(($filters['user_id'] ?? '') !== '', fn ($query, $id) => $query->where('user_id', (int) $id))
            ->orderBy($filters['sort'] ?? 'id', $filters['direction'] ?? 'desc')
            ->paginate($perPage)
            ->appends($filters);
    }

    public function findWithUser(int $id): OcrDocument
    {
        return $this->newQuery()
            ->with(['user:id,name,email'])
            ->findOrFail($id);
    }

    public function markCompleted(OcrDocument $document, string $text, array $meta = []): OcrDocument
    {
        $document->update([
            'status' => OcrDocument::STATUS_COMPLETED,
            'extracted_text' => $text,
            'meta' => array_merge($document->meta ?? [], $meta),
            'error' => null,
        ]);

        return $document->refresh();
    }

    public function markFailed(OcrDocument $document, string $error): OcrDocument
    {
        $document->update([
            'status' => OcrDocument::STATUS_FAILED,
            'error' => $error,
        ]);

        return $document->refresh();
    }

    public function countCompleted(): int
    {
        return $this->newQuery()->where('status', OcrDocument::STATUS_COMPLETED)->count();
    }
}
