<?php

namespace App\Http\Controllers\Admin\Api;

use App\Contracts\Repositories\OcrDocumentRepositoryInterface;
use App\Contracts\Repositories\SongRepositoryInterface;
use App\Contracts\Repositories\SongTranslationRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Models\OcrDocument;
use App\Services\Ai\AiClientManager;
use App\Services\Ai\AiException;
use App\Services\OcrService;
use App\Services\SongAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AiController extends Controller
{
    public function __construct(
        private readonly OcrService $ocr,
        private readonly SongAiService $songAi,
        private readonly OcrDocumentRepositoryInterface $documents,
        private readonly SongRepositoryInterface $songs,
        private readonly SongTranslationRepositoryInterface $translations,
        private readonly AiClientManager $ai,
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Driver status
    |--------------------------------------------------------------------------
    */

    public function status()
    {
        return response()->json([
            'driver' => config('ai.driver'),
            'configured' => $this->ai->configured(),
            'drivers' => $this->ai->available(),
            'ocr' => [
                'driver' => config('ai.ocr_driver') ?: config('ai.driver'),
                'configured' => $this->ai->ocrConfigured(),
                'max_size_kb' => (int) config('ai.ocr.max_size_kb'),
                'allowed_types' => config('ai.ocr.allowed_types'),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | OCR uploads
    |--------------------------------------------------------------------------
    */

    public function uploadOcr(Request $request)
    {
        $request->validate([
            'file' => 'required|file',
            'target_type' => 'nullable|string|max:50',
            'target_id' => 'nullable|integer',
        ]);

        $document = $this->ocr->process(
            $request->file('file'),
            $request->user(),
            [
                'type' => $request->input('target_type'),
                'id' => $request->input('target_id'),
            ]
        );

        $status = $document->status === OcrDocument::STATUS_FAILED ? 422 : 201;

        return response()->json($document->load('user:id,name,email'), $status);
    }

    public function documents(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:pending,processing,completed,failed',
            'user_id' => 'nullable|integer',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        return response()->json(
            $this->documents->paginateWithUser(
                $filters,
                (int) ($filters['per_page'] ?? config('admin.per_page.default', 15))
            )
        );
    }

    public function document(int $id)
    {
        return response()->json($this->documents->findWithUser($id));
    }

    public function destroyDocument(Request $request, int $id)
    {
        $document = $this->documents->findWithUser($id);

        if ($document->user_id !== $request->user()->id && ! $request->user()->can('ai.manage')) {
            return response()->json(['message' => 'Not authorized to delete this document.'], 403);
        }

        Storage::disk($document->disk)->delete($document->path);
        $this->documents->delete($document);

        return response()->json(['message' => 'Document deleted successfully.']);
    }

    /**
     * Write the extracted text of a document into a target field.
     */
    public function applyDocument(Request $request, int $id)
    {
        $document = $this->documents->findOrFail($id);

        $data = $request->validate([
            'target_type' => 'required|string|max:50',
            'target_id' => 'required|integer',
            'field' => 'required|string|max:100',
        ]);

        $targets = config('admin.ocr_targets', []);
        $targetConfig = $targets[$data['target_type']] ?? null;

        if ($targetConfig === null) {
            throw ValidationException::withMessages([
                'target_type' => 'Unknown OCR target. Allowed: '.implode(', ', array_keys($targets)).'.',
            ]);
        }

        if (! in_array($data['field'], $targetConfig['fields'], true)) {
            throw ValidationException::withMessages([
                'field' => 'Field must be one of: '.implode(', ', $targetConfig['fields']).'.',
            ]);
        }

        $model = $targetConfig['model'];
        $target = $model::query()->findOrFail($data['target_id']);

        $this->ocr->apply($document, $target, $data['field']);

        return response()->json([
            'message' => 'Extracted text applied successfully.',
            'document' => $this->documents->findWithUser($document->id),
            'target' => $target->refresh(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Song translation / romanization
    |--------------------------------------------------------------------------
    */

    public function languages()
    {
        return response()->json([
            'data' => $this->songAi->languages(),
            'configured' => $this->ai->configured(),
            'driver' => config('ai.driver'),
        ]);
    }

    public function generate(Request $request, int $songId)
    {
        $song = $this->songs->findOrFail($songId);

        $data = $request->validate([
            'languages' => 'required|array|min:1',
            'languages.*' => 'string|max:10',
            'mode' => 'required|in:translation,romanization,both',
        ]);

        try {
            $results = $this->songAi->generate($song, $data['languages'], $data['mode'], $request->user());
        } catch (AiException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => count($results).' variation(s) generated.',
            'translations' => $this->translations->forTranslatable($song),
        ]);
    }

    /**
     * Transliterate the current song into other Indian scripts and save each
     * script version as a brand-new song inside a chosen target songbook.
     */
    public function convertScripts(Request $request, int $songId)
    {
        $song = $this->songs->findOrFail($songId);

        $data = $request->validate([
            'targets' => 'required|array|min:1',
            'targets.*' => 'string|max:10',
            'book_id' => 'required|integer|exists:jeah_books,id',
        ]);

        try {
            $conversions = $this->songAi->convertScript($song, $data['targets']);
        } catch (AiException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $bookId = (int) $data['book_id'];
        $created = [];

        foreach ($conversions as $conversion) {
            $number = $this->songs->nextNumber($bookId);

            $newSong = $this->songs->create([
                'book_id' => $bookId,
                'chapter_number' => $number,
                'chapter_title' => $conversion['title'] !== '' ? $conversion['title'] : 'Song '.$number,
                'chapter' => $conversion['body'],
                'status' => 1,
                'orders' => $song->orders ?? 0,
            ]);

            $created[] = [
                'id' => $newSong->id,
                'chapter_number' => $number,
                'language' => $conversion['language'],
                'title' => $newSong->chapter_title,
            ];
        }

        return response()->json([
            'message' => count($created).' script version(s) created.',
            'created' => $created,
        ]);
    }

    public function regenerate(Request $request, int $songId)
    {
        $song = $this->songs->findOrFail($songId);

        try {
            $results = $this->songAi->regenerate($song, $request->user());
        } catch (AiException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => count($results).' variation(s) regenerated.',
            'translations' => $this->translations->forTranslatable($song),
        ]);
    }

    public function songTranslations(int $songId)
    {
        $song = $this->songs->findOrFail($songId);

        return response()->json(['data' => $this->translations->forTranslatable($song)]);
    }

    public function updateTranslation(Request $request, int $songId, int $translationId)
    {
        $song = $this->songs->findOrFail($songId);

        $data = $request->validate([
            'title' => 'nullable|string|max:500',
            'body' => 'sometimes|required|string',
            'status' => 'nullable|in:draft,published',
        ]);

        $translation = $this->translations->findOrFail($translationId);
        $this->translations->update($translation, $data);

        return response()->json([
            'message' => 'Translation updated.',
            'translations' => $this->translations->forTranslatable($song),
        ]);
    }

    public function deleteTranslation(int $songId, int $translationId)
    {
        $song = $this->songs->findOrFail($songId);

        $this->translations->deleteForTranslatable($song, $translationId);

        return response()->json([
            'message' => 'Translation deleted.',
            'translations' => $this->translations->forTranslatable($song),
        ]);
    }
}
