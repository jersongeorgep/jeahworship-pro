<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\JeahBook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class JeahBookApiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = JeahBook::with('category');

        // Filter by category if provided
        if ($request->has('cate_id')) {
            $query->where('cate_id', $request->cate_id);
        }

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $books = $query->get();
        return response()->json($books);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'cate_id'    => 'required|integer|exists:jeah_category,id',
            'books_name' => 'required|string|max:255',
            'cover_img'  => 'nullable|image|max:5120', // 5MB max
            'status'     => 'required|integer|in:0,1',
        ]);

        $data = $request->all();

        // Handle image upload
        if ($request->hasFile('cover_img')) {
            $data['cover_img'] = $request->file('cover_img')->store('books', 'public');
        }

        $book = JeahBook::create($data);

        return response()->json([
            'message' => 'Book created successfully',
            'data'    => $book->load('category')
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $book = JeahBook::with(['category', 'chapters'])->find($id);

        if (!$book) {
            return response()->json(['message' => 'Book not found'], 404);
        }

        return response()->json($book);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $book = JeahBook::find($id);

        if (!$book) {
            return response()->json(['message' => 'Book not found'], 404);
        }

        $request->validate([
            'cate_id'    => 'nullable|integer|exists:jeah_category,id',
            'books_name' => 'nullable|string|max:255',
            'cover_img'  => 'nullable|image|max:5120',
            'status'     => 'nullable|integer|in:0,1',
        ]);

        $data = $request->all();

        // Handle image upload
        if ($request->hasFile('cover_img')) {
            // Delete old image if exists
            if ($book->cover_img) {
                Storage::disk('public')->delete($book->cover_img);
            }
            $data['cover_img'] = $request->file('cover_img')->store('books', 'public');
        }

        $book->update($data);

        return response()->json([
            'message' => 'Book updated successfully',
            'data'    => $book->load('category')
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $book = JeahBook::find($id);

        if (!$book) {
            return response()->json(['message' => 'Book not found'], 404);
        }

        // Delete cover image if exists
        if ($book->cover_img) {
            Storage::disk('public')->delete($book->cover_img);
        }

        $book->delete();

        return response()->json(['message' => 'Book deleted successfully']);
    }
}
