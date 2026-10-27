<?php

namespace App\Http\Controllers\Admin\Api;

use App\Contracts\Repositories\SongRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Services\SongAudioService;
use Illuminate\Http\Request;

class SongController extends Controller
{
    public function __construct(
        private readonly SongRepositoryInterface $songs,
        private readonly SongAudioService $audio,
    ) {
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'book_id' => 'nullable|integer',
            'language_id' => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'status' => 'nullable|in:0,1,true,false',
            'has_translations' => 'nullable|in:0,1,true,false',
            'sort' => 'nullable|string|in:id,chapter_number,chapter_title,orders,created_at',
            'direction' => 'nullable|string|in:asc,desc',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        return response()->json(
            $this->songs->paginateWithRelations(
                $filters,
                (int) ($filters['per_page'] ?? config('admin.per_page.default', 15))
            )
        );
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if (empty($data['chapter_number'])) {
            $data['chapter_number'] = $this->songs->nextNumber((int) $data['book_id']);
        }

        $song = $this->songs->create($data);

        return response()->json($this->songs->findWithRelations($song->id), 201);
    }

    public function show(int $id)
    {
        return response()->json($this->songs->findWithRelations($id));
    }

    public function update(Request $request, int $id)
    {
        $song = $this->songs->findOrFail($id);
        $data = $this->validated($request, $song->book_id);

        $this->songs->update($song, $data);

        return response()->json($this->songs->findWithRelations($id));
    }

    public function destroy(int $id)
    {
        $song = $this->songs->findOrFail($id);
        $this->audio->removeStoredFile($song->audio_path);
        $song->translations()->delete();
        $this->songs->delete($song);

        return response()->json(['message' => 'Song deleted successfully.']);
    }

    public function nextNumber(Request $request)
    {
        $request->validate(['book_id' => 'required|integer|exists:jeah_books,id']);

        return response()->json([
            'chapter_number' => $this->songs->nextNumber((int) $request->query('book_id')),
        ]);
    }

    /**
     * Upload (or replace) an optional audio attachment for a song.
     */
    public function uploadAudio(Request $request, int $id)
    {
        $song = $this->songs->findOrFail($id);

        $request->validate([
            'file' => 'required|file',
        ]);

        $song = $this->audio->store($song, $request->file('file'));

        return response()->json([
            'message' => 'Audio uploaded successfully.',
            'song' => $song,
        ]);
    }

    /**
     * Attach an externally hosted audio URL to a song.
     */
    public function attachAudioUrl(Request $request, int $id)
    {
        $song = $this->songs->findOrFail($id);

        $data = $request->validate([
            'audio_url' => 'required|url|max:2048',
        ]);

        $song = $this->audio->attachUrl($song, $data['audio_url']);

        return response()->json([
            'message' => 'Audio URL attached successfully.',
            'song' => $song,
        ]);
    }

    public function destroyAudio(int $id)
    {
        $song = $this->songs->findOrFail($id);
        $song = $this->audio->remove($song);

        return response()->json([
            'message' => 'Audio removed successfully.',
            'song' => $song,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $currentBookId = null): array
    {
        $bookId = $request->input('book_id', $currentBookId);

        return $request->validate([
            'book_id' => 'required|integer|exists:jeah_books,id',
            'chapter_number' => 'nullable|integer|min:1',
            'chapter_title' => 'required|string|max:500',
            'chapter' => 'nullable|string',
            'status' => 'nullable|boolean',
            'orders' => 'nullable|integer|min:0',
        ]) + [
            'chapter' => (string) $request->input('chapter', ''),
            'status' => (int) $request->input('status', 1),
        ];
    }
}
