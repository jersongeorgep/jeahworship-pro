<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\JeahChapter;
use Illuminate\Http\Request;

class JeahChapterApiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = JeahChapter::with('book');

        // Filter by book if provided
        if ($request->has('book_id')) {
            $query->where('book_id', $request->book_id);
        }

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Order by orders field or chapter_number
        $query->orderBy('orders', 'asc')->orderBy('chapter_number', 'asc');

        $chapters = $query->get();
        return response()->json($chapters);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'book_id'        => 'required|integer|exists:jeah_books,id',
            'chapter_number' => 'required|integer|min:1',
            'chapter_title'  => 'required|string|max:255',
            'chapter'        => 'required|string',
            'status'         => 'required|integer|in:0,1',
            'orders'         => 'nullable|integer',
        ]);

        $chapter = JeahChapter::create($request->all());

        return response()->json([
            'message' => 'Chapter created successfully',
            'data'    => $chapter->load('book')
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $chapter = JeahChapter::with('book')->find($id);

        if (!$chapter) {
            return response()->json(['message' => 'Chapter not found'], 404);
        }

        return response()->json($chapter);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $chapter = JeahChapter::find($id);

        if (!$chapter) {
            return response()->json(['message' => 'Chapter not found'], 404);
        }

        $request->validate([
            'book_id'        => 'nullable|integer|exists:jeah_books,id',
            'chapter_number' => 'nullable|integer|min:1',
            'chapter_title'  => 'nullable|string|max:255',
            'chapter'        => 'nullable|string',
            'status'         => 'nullable|integer|in:0,1',
            'orders'         => 'nullable|integer',
        ]);

        $chapter->update($request->all());

        return response()->json([
            'message' => 'Chapter updated successfully',
            'data'    => $chapter->load('book')
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $chapter = JeahChapter::find($id);

        if (!$chapter) {
            return response()->json(['message' => 'Chapter not found'], 404);
        }

        $chapter->delete();

        return response()->json(['message' => 'Chapter deleted successfully']);
    }
}
