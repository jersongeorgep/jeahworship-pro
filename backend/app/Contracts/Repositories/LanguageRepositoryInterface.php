<?php

namespace App\Contracts\Repositories;

use App\Models\JeahCategory;

interface LanguageRepositoryInterface extends RepositoryInterface
{
    /**
     * Language groups used to classify songbooks (jeah_category).
     *
     * @return array<int, array<string, mixed>>
     */
    public function options(): array;

    /**
     * @return array<int, JeahCategory>
     */
    public function allActive(): array;
}
