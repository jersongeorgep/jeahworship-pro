<?php

namespace App\Http\Controllers\Admin\Api;

use App\Contracts\Repositories\SongbookRepositoryInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SongbookController extends Controller
{
    public function __construct(private readonly SongbookRepositoryInterface $books)
    {
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'language_id' => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'status' => 'nullable|boolean',
            'sort' => 'nullable|string|in:id,books_name,status,created_at',
            'direction' => 'nullable|string|in:asc,desc',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        return response()->json(
            $this->books->paginateWithRelations(
                $filters,
                (int) ($filters['per_page'] ?? config('admin.per_page.default', 15))
            )
        );
    }

    public function store(Request $request)
    {
        $book = $this->books->create($this->validated($request));

        return response()->json($this->books->findWithRelations($book->id), 201);
    }

    public function show(int $id)
    {
        return response()->json($this->books->findWithRelations($id));
    }

    public function update(Request $request, int $id)
    {
        $book = $this->books->findOrFail($id);
        $this->books->update($book, $this->validated($request));

        return response()->json($this->books->findWithRelations($id));
    }

    public function destroy(int $id)
    {
        $book = $this->books->findOrFail($id);

        if ($book->chapters()->exists()) {
            return response()->json([
                'message' => 'This songbook still contains songs. Remove them first.',
            ], 422);
        }

        $this->books->delete($book);

        return response()->json(['message' => 'Songbook deleted successfully.']);
    }

    public function options()
    {
        return response()->json(['data' => $this->books->options()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'books_name' => 'required|string|max:255',
            'cate_id' => 'required|integer|exists:jeah_category,id',
            'category_id' => 'nullable|integer|exists:categories,id',
            'description' => 'nullable|string',
            'cover_img' => 'nullable|string|max:255',
            'status' => 'nullable|boolean',
        ]);

        $data['status'] = (int) $request->input('status', 1);

        return $data;
    }
}
