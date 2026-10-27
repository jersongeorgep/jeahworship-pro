<?php

namespace App\Services;

use App\Contracts\Repositories\OcrDocumentRepositoryInterface;
use App\Models\OcrDocument;
use App\Models\User;
use App\Services\Ai\AiClientManager;
use App\Services\Ai\AiException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OcrService
{
    public function __construct(
        private readonly AiClientManager $ai,
        private readonly OcrDocumentRepositoryInterface $documents,
    ) {
    }

    /**
     * Store the upload and run AI powered text extraction on it.
     *
     * @param  array{type?: string, id?: int|string}  $target
     */
    public function process(UploadedFile $file, User $user, array $target = []): OcrDocument
    {
        $this->validate($file);

        $path = $file->store('ocr/'.now()->format('Y-m'), 'public');

        $document = $this->documents->create([
            'user_id' => $user->id,
            'disk' => 'public',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'status' => OcrDocument::STATUS_PROCESSING,
            'target_type' => $target['type'] ?? null,
            'target_id' => $target['id'] ?? null,
        ]);

        try {
            $result = $this->ai->ocrDriver()->extractText(
                (string) $file->getRealPath(),
                (string) $file->getMimeType(),
                $file->getClientOriginalName()
            );

            $meta = array_filter([
                'model' => $result->model,
                'filename' => $result->meta['filename'] ?? null,
                'usage' => $result->meta['usage'] ?? null,
            ], fn ($value) => $value !== null);

            return $this->documents->markCompleted($document, $result->text, $meta);
        } catch (AiException $e) {
            Storage::disk('public')->delete($path);

            return $this->documents->markFailed($document, $e->getMessage());
        }
    }

    /**
     * Write the extracted text into a field of the target model (e.g. a song).
     */
    public function apply(OcrDocument $document, Model $target, string $field): Model
    {
        if (! $document->isCompleted()) {
            throw ValidationException::withMessages([
                'document' => 'This document has no extracted text yet.',
            ]);
        }

        $attributes = $target->getAttributes();

        if (! array_key_exists($field, $attributes)) {
            throw ValidationException::withMessages([
                'field' => "Field [{$field}] does not exist on ".get_class($target).'.',
            ]);
        }

        $existing = (string) ($attributes[$field] ?? '');
        $separator = trim($existing) === '' ? '' : "\n\n";

        $target->{$field} = $existing.$separator.$document->extracted_text;
        $target->save();

        $document->update([
            'target_type' => $target->getMorphClass(),
            'target_id' => $target->getKey(),
        ]);

        return $target->refresh();
    }

    private function validate(UploadedFile $file): void
    {
        $allowed = config('ai.ocr.allowed_types', []);
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = (string) $file->getMimeType();

        $isAllowed = in_array($extension, $allowed, true)
            || collect($allowed)->contains(fn ($type) => str_contains($mime, $type));

        if (! $isAllowed) {
            throw ValidationException::withMessages([
                'file' => 'Unsupported file type. Allowed: '.implode(', ', $allowed).'.',
            ]);
        }

        $maxKb = (int) config('ai.ocr.max_size_kb', 20480);

        if ($file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages([
                'file' => 'The file may not be greater than '.$maxKb.' KB.',
            ]);
        }
    }
}
