<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;

class JeahChapter extends Model
{
    protected $table = 'jeah_chapters';

    protected $fillable = [
        'book_id',
        'chapter_number',
        'chapter_title',
        'chapter',
        'audio_path',
        'audio_duration',
        'status',
        'orders',
    ];

    protected $casts = [
        'book_id' => 'integer',
        'chapter_number' => 'integer',
        'status' => 'integer',
        'orders' => 'integer',
        'audio_duration' => 'integer',
    ];

    protected $appends = [
        'audio_url',
        'has_audio',
    ];

    public function book()
    {
        return $this->belongsTo(JeahBook::class, 'book_id');
    }

    public function translations(): MorphMany
    {
        return $this->morphMany(SongTranslation::class, 'translatable');
    }

    public function getAudioUrlAttribute(): ?string
    {
        return $this->playableAudioUrl();
    }

    public function getHasAudioAttribute(): bool
    {
        return ! empty($this->audio_path);
    }

    /**
     * Resolve an external URL or a locally stored path into a playable URL.
     */
    public function playableAudioUrl(): ?string
    {
        if (empty($this->audio_path)) {
            return null;
        }

        if (preg_match('#^https?://#i', $this->audio_path)) {
            return $this->audio_path;
        }

        return Storage::disk('public')->url($this->audio_path);
    }
}
