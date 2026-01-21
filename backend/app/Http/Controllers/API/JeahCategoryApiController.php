<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\JeahCategory;
use Illuminate\Http\Request;

class JeahCategoryApiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categories = JeahCategory::with('books')->get();
        return response()->json($categories);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'cate_name' => 'required|string|max:255',
            'status'    => 'required|integer|in:0,1',
        ]);

        $category = JeahCategory::create($request->all());

        return response()->json([
            'message' => 'Category created successfully',
            'data'    => $category
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $category = JeahCategory::with('books')->find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        return response()->json($category);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $category = JeahCategory::find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        $request->validate([
            'cate_name' => 'nullable|string|max:255',
            'status'    => 'nullable|integer|in:0,1',
        ]);

        $category->update($request->all());

        return response()->json([
            'message' => 'Category updated successfully',
            'data'    => $category
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $category = JeahCategory::find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        // Check if category has books
        if ($category->books()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete category with existing books'
            ], 422);
        }

        $category->delete();

        return response()->json(['message' => 'Category deleted successfully']);
    }
}
