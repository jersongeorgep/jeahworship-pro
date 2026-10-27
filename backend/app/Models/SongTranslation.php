<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SongTranslation extends Model
{
    protected $fillable = [
        'translatable_type',
        'translatable_id',
        'language_code',
        'language_name',
        'type',
        'title',
        'body',
        'status',
        'ai_model',
        'generated_by',
    ];

    protected $casts = [
        'body' => 'string',
    ];

    public const TYPE_TRANSLATION = 'translation';

    public const TYPE_ROMANIZATION = 'romanization';

    public function translatable(): MorphTo
    {
        return $this->morphTo();
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function scopeForLanguage($query, string $code)
    {
        return $query->where('language_code', $code);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}
