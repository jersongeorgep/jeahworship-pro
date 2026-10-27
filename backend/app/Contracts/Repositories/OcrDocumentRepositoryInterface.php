<?php

namespace App\Contracts\Repositories;

use App\Models\OcrDocument;
use Illuminate\Pagination\LengthAwarePaginator;

interface OcrDocumentRepositoryInterface extends RepositoryInterface
{
    /**
     * @return LengthAwarePaginator<OcrDocument>
     */
    public function paginateWithUser(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findWithUser(int $id): OcrDocument;

    public function markCompleted(OcrDocument $document, string $text, array $meta = []): OcrDocument;

    public function markFailed(OcrDocument $document, string $error): OcrDocument;

    public function countCompleted(): int;
}
