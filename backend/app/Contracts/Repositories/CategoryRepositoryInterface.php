<?php

namespace App\Contracts\Repositories;

use App\Models\JeahCategory;

interface CategoryRepositoryInterface extends RepositoryInterface
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function tree(): array;
}
