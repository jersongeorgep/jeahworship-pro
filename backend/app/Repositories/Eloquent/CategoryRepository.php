<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Repository;

use App\Contracts\Repositories\CategoryRepositoryInterface;
use App\Models\Category;

class CategoryRepository extends Repository implements CategoryRepositoryInterface
{
    protected function modelClass(): string
    {
        return Category::class;
    }

    public function tree(): array
    {
        return $this->newQuery()
            ->withCount('books')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'icon' => $category->icon,
                'books_count' => (int) $category->books_count,
                'created_at' => $category->created_at?->toDateString(),
            ])
            ->all();
    }
}
