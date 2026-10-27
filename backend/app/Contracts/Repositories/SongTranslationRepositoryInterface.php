<?php

namespace App\Contracts\Repositories;

use App\Models\SongTranslation;
use Illuminate\Database\Eloquent\Model;

interface SongTranslationRepositoryInterface extends RepositoryInterface
{
    /**
     * @return array<int, SongTranslation>
     */
    public function forTranslatable(Model $translatable): array;

    public function findForTranslatable(Model $translatable, string $languageCode, string $type): ?SongTranslation;

    /**
     * Create or update a translation row.
     *
     * @param array<string, mixed> $attributes
     */
    public function upsert(array $attributes): SongTranslation;

    public function deleteForTranslatable(Model $translatable, int $translationId): bool;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function countsByLanguage(): array;

    public function countAll(): int;
}
