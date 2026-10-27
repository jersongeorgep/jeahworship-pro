<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Repository;

use App\Contracts\Repositories\SongTranslationRepositoryInterface;
use App\Models\SongTranslation;
use Illuminate\Database\Eloquent\Model;

class SongTranslationRepository extends Repository implements SongTranslationRepositoryInterface
{
    protected function modelClass(): string
    {
        return SongTranslation::class;
    }

    public function forTranslatable(Model $translatable): array
    {
        return $translatable->translations()
            ->with('generator:id,name')
            ->orderBy('language_code')
            ->orderBy('type')
            ->get()
            ->all();
    }

    public function findForTranslatable(Model $translatable, string $languageCode, string $type): ?SongTranslation
    {
        return $this->newQuery()
            ->where('translatable_type', $translatable->getMorphClass())
            ->where('translatable_id', $translatable->getKey())
            ->where('language_code', $languageCode)
            ->where('type', $type)
            ->first();
    }

    public function upsert(array $attributes): SongTranslation
    {
        $translation = $this->newQuery()
            ->where('translatable_type', $attributes['translatable_type'])
            ->where('translatable_id', $attributes['translatable_id'])
            ->where('language_code', $attributes['language_code'])
            ->where('type', $attributes['type'])
            ->first();

        $translation ??= new SongTranslation();

        $translation->fill($attributes)->save();

        return $translation;
    }

    public function deleteForTranslatable(Model $translatable, int $translationId): bool
    {
        return (bool) $this->newQuery()
            ->where('translatable_type', $translatable->getMorphClass())
            ->where('translatable_id', $translatable->getKey())
            ->where('id', $translationId)
            ->delete();
    }

    public function countsByLanguage(): array
    {
        return $this->newQuery()
            ->selectRaw('language_code, language_name, COUNT(*) as total')
            ->groupBy('language_code', 'language_name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'code' => $row->language_code,
                'label' => $row->language_name,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    public function countAll(): int
    {
        return $this->newQuery()->count();
    }
}
