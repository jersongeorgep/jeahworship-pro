<?php

namespace App\Services;

use App\Contracts\Repositories\SongTranslationRepositoryInterface;
use App\Models\JeahChapter;
use App\Models\SongTranslation;
use App\Models\User;
use App\Services\Ai\AiClientManager;
use App\Services\Ai\AiException;
use Illuminate\Database\Eloquent\Model;

class SongAiService
{
    public const MODE_TRANSLATE = 'translation';

    public const MODE_ROMANIZE = 'romanization';

    public const MODE_BOTH = 'both';

    public function __construct(
        private readonly AiClientManager $ai,
        private readonly SongTranslationRepositoryInterface $translations,
    ) {
    }

    /**
     * Languages offered in the admin UI.
     *
     * @return array<int, array<string, string>>
     */
    public function languages(): array
    {
        return config('ai.languages', []);
    }

    public function language(string $code): ?array
    {
        return collect($this->languages())->firstWhere('code', $code);
    }

    /**
     * @throws AiException
     */
    private function ensureConfigured(): void
    {
        if (! $this->ai->configured()) {
            throw new AiException('The AI provider is not configured. Add an API key to enable translation and romanization.');
        }
    }

    /**
     * Generate translations and/or romanizations for a song.
     *
     * @param  array<int, string>  $languageCodes
     * @return array<int, SongTranslation>
     */
    /**
     * Transliterate (script-only) the song into one or more target scripts.
     * Returns raw payloads; callers decide how/where to persist them.
     *
     * @param  array<int, string>  $languageCodes
     * @return array<int, array{code: string, language: array<string, string>, title: string, body: string}>
     *
     * @throws AiException
     */
    public function convertScript(Model $song, array $languageCodes): array
    {
        $this->ensureConfigured();

        $known = collect($this->languages())->pluck('code')->all();
        $requested = array_values(array_intersect($languageCodes, $known));

        if ($requested === []) {
            throw new AiException('None of the requested languages are supported.');
        }

        $source = $this->source($song);
        $results = [];

        foreach ($requested as $code) {
            $language = $this->language((string) $code);

            if ($language === null) {
                continue;
            }

            $system = strtr((string) config('ai.translation.script_conversion_prompt'), [
                '{language}' => $language['name'],
                '{native_name}' => $language['native_name'],
                '{script}' => $language['script'],
            ]);

            $raw = $this->ai->driver()->complete($system, $this->userMessage($source), [
                'json' => true,
                'temperature' => 0.2,
            ]);

            $payload = $this->parseJson($raw);
            $title = trim((string) ($payload['title'] ?? ''));
            $body = trim((string) ($payload['body'] ?? ''));

            if (trim(strip_tags($body)) === '') {
                throw new AiException('The AI returned an empty script conversion for '.$language['name'].'.');
            }

            $results[] = [
                'code' => $language['code'],
                'language' => $language,
                'title' => $title !== '' ? $title : (string) ($source['title'] ?? ''),
                'body' => $body,
            ];
        }

        return $results;
    }

    public function generate(Model $song, array $languageCodes, string $mode, ?User $user = null): array
    {
        $this->ensureConfigured();

        $known = collect($this->languages())->pluck('code')->all();
        $requested = array_values(array_intersect($languageCodes, $known));

        if ($requested === []) {
            throw new AiException('None of the requested languages are supported.');
        }

        $source = $this->source($song);
        $results = [];

        foreach ($requested as $code) {
            $language = $this->language((string) $code);

            if ($language === null) {
                continue;
            }

            if (in_array($mode, [self::MODE_TRANSLATE, self::MODE_BOTH], true)) {
                $results[] = $this->translate($song, $language, $source, $user);
            }

            if (in_array($mode, [self::MODE_ROMANIZE, self::MODE_BOTH], true)) {
                $results[] = $this->romanize($song, $language, $source, $user);
            }
        }

        return $results;
    }

    /**
     * @return array<int, SongTranslation>
     */
    public function regenerate(Model $song, ?User $user = null): array
    {
        $this->ensureConfigured();

        $existing = $this->translations->forTranslatable($song);
        $results = [];

        foreach ($existing as $translation) {
            $language = $this->language($translation->language_code);

            if ($language === null) {
                continue;
            }

            $source = $this->source($song);

            $results[] = $translation->type === self::MODE_ROMANIZE
                ? $this->romanize($song, $language, $source, $user)
                : $this->translate($song, $language, $source, $user);
        }

        return $results;
    }

    /**
     * @param  array<string, string>  $language
     * @param  array{title: string, lyrics: string}  $source
     */
    private function translate(Model $song, array $language, array $source, ?User $user): SongTranslation
    {
        $system = strtr((string) config('ai.translation.prompt'), [
            '{language}' => $language['name'],
            '{native_name}' => $language['native_name'],
        ]);

        $raw = $this->ai->driver()->complete($system, $this->userMessage($source), [
            'json' => true,
            'temperature' => 0.3,
        ]);

        return $this->persist($song, $language, self::MODE_TRANSLATE, $raw, $user);
    }

    /**
     * @param  array<string, string>  $language
     * @param  array{title: string, lyrics: string}  $source
     */
    private function romanize(Model $song, array $language, array $source, ?User $user): SongTranslation
    {
        $system = strtr((string) config('ai.translation.romanization_prompt'), [
            '{language}' => $language['name'],
            '{native_name}' => $language['native_name'],
            '{script}' => $language['script'],
        ]);

        $raw = $this->ai->driver()->complete($system, $this->userMessage($source), [
            'json' => true,
            'temperature' => 0.2,
        ]);

        return $this->persist($song, $language, self::MODE_ROMANIZE, $raw, $user);
    }

    /**
     * @param  array<string, string>  $language
     * @param  array{title: string, lyrics: string}  $source
     */
    private function userMessage(array $source): string
    {
        return "TITLE:\n".$source['title']."\n\nLYRICS:\n".$source['lyrics'];
    }

    /**
     * @param  array<string, string>  $language
     */
    private function persist(Model $song, array $language, string $type, string $raw, ?User $user): SongTranslation
    {
        $payload = $this->parseJson($raw);

        $title = trim((string) ($payload['title'] ?? ''));
        $body = (string) ($payload['body'] ?? '');

        if ($title === '' && $type === self::MODE_TRANSLATE) {
            $title = $song->getAttribute('chapter_title')
                ?? $song->getAttribute('title')
                ?? '';
        }

        if (trim(strip_tags($body)) === '') {
            throw new AiException('The AI returned an empty '.($type === self::MODE_ROMANIZE ? 'romanization' : 'translation').'.');
        }

        return $this->translations->upsert([
            'translatable_type' => $song->getMorphClass(),
            'translatable_id' => $song->getKey(),
            'language_code' => $language['code'],
            'language_name' => $language['name'],
            'type' => $type,
            'title' => $title !== '' ? $title : null,
            'body' => $this->toHtml($body),
            'status' => 'published',
            'ai_model' => $this->ai->driver()->chatModel(),
            'generated_by' => $user?->getKey(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function parseJson(string $raw): array
    {
        $clean = trim(preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($raw)) ?? '');
        $decoded = json_decode($clean, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        // Fallback: treat the whole response as the body text.
        return ['title' => '', 'body' => $clean];
    }

    private function toHtml(string $text): string
    {
        return collect(preg_split('/\R/u', $text) ?: [])
            ->filter(fn (string $line) => trim($line) !== '')
            ->map(fn (string $line) => '<p>'.e(trim($line)).'</p>')
            ->implode('');
    }

    /**
     * Pull a plain-text title + lyrics out of any supported song model.
     *
     * @return array{title: string, lyrics: string}
     */
    public function source(Model $song): array
    {
        if ($song instanceof JeahChapter) {
            return [
                'title' => trim((string) $song->chapter_title),
                'lyrics' => $this->htmlToText((string) $song->chapter),
            ];
        }

        return [
            'title' => trim((string) ($song->getAttribute('chapter_title') ?? $song->getAttribute('title') ?? '')),
            'lyrics' => $this->htmlToText((string) ($song->getAttribute('chapter') ?? $song->getAttribute('body') ?? $song->getAttribute('description') ?? '')),
        ];
    }

    private function htmlToText(string $html): string
    {
        $text = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;
        $text = preg_replace('/<\/p>/i', "\n", $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $lines = preg_split('/\R/u', $text) ?: [];
        $lines = array_filter(array_map('trim', $lines), fn (string $line) => $line !== '');

        return implode("\n", $lines);
    }
}
