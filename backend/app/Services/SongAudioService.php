<?php

namespace App\Services;

use App\Models\JeahChapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SongAudioService
{
    public const DISK = 'public';

    public const DIRECTORY = 'songs/audio';

    /**
     * Store an uploaded audio file and attach it to the song, replacing any
     * previously stored file. External URLs are accepted via attachUrl().
     */
    public function store(JeahChapter $song, UploadedFile $file): JeahChapter
    {
        $this->validate($file);

        $extension = strtolower($file->getClientOriginalExtension()) ?: 'mp3';
        $name = Str::slug((string) $song->chapter_title) ?: 'song';
        $filename = $song->id.'-'.$name.'-'.Str::random(6).'.'.$extension;

        $path = $file->storeAs(self::DIRECTORY, $filename, self::DISK);

        $this->removeStoredFile($song->audio_path);

        $song->forceFill([
            'audio_path' => $path,
        ])->save();

        return $song->refresh();
    }

    /**
     * Attach an externally hosted audio URL (e.g. a CDN) instead of a file.
     */
    public function attachUrl(JeahChapter $song, string $url): JeahChapter
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw ValidationException::withMessages([
                'audio_url' => 'The audio URL is not a valid URL.',
            ]);
        }

        $this->removeStoredFile($song->audio_path);

        $song->forceFill(['audio_path' => $url])->save();

        return $song->refresh();
    }

    /**
     * Remove the song's audio reference and delete any locally stored file.
     */
    public function remove(JeahChapter $song): JeahChapter
    {
        $this->removeStoredFile($song->audio_path);

        $song->forceFill([
            'audio_path' => null,
            'audio_duration' => null,
        ])->save();

        return $song->refresh();
    }

    public function removeStoredFile(?string $path): void
    {
        if (empty($path) || preg_match('#^https?://#i', $path)) {
            return;
        }

        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    private function validate(UploadedFile $file): void
    {
        $allowed = config('admin.audio.allowed_types', []);
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = (string) $file->getMimeType();

        $isAllowed = $extension !== '' && in_array($extension, $allowed, true);

        if (! $isAllowed) {
            throw ValidationException::withMessages([
                'file' => 'Unsupported audio type. Allowed: '.implode(', ', $allowed).'.',
            ]);
        }

        $maxKb = (int) config('admin.audio.max_size_kb', 20480);

        if ($file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages([
                'file' => 'The audio file may not be greater than '.round($maxKb / 1024, 1).' MB.',
            ]);
        }
    }
}
