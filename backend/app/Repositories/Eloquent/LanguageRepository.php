<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Repository;

use App\Contracts\Repositories\LanguageRepositoryInterface;
use App\Models\JeahCategory;

class LanguageRepository extends Repository implements LanguageRepositoryInterface
{
    protected function modelClass(): string
    {
        return JeahCategory::class;
    }

    public function options(): array
    {
        return $this->newQuery()
            ->orderBy('id')
            ->get(['id', 'cate_name', 'status'])
            ->map(fn ($language) => [
                'id' => $language->id,
                'name' => $language->cate_name,
                'status' => (int) $language->status,
            ])
            ->all();
    }

    public function allActive(): array
    {
        return $this->newQuery()
            ->where('status', 1)
            ->orderBy('id')
            ->get()
            ->all();
    }
}
