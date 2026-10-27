<?php

namespace App\Http\Controllers\Admin\Api;

use App\Contracts\Repositories\CategoryRepositoryInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryRepositoryInterface $categories)
    {
    }

    public function index()
    {
        return response()->json(['data' => $this->categories->tree()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'icon' => 'nullable|string|max:255',
        ]);

        return response()->json($this->categories->create($data), 201);
    }

    public function update(Request $request, int $id)
    {
        $category = $this->categories->findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255|unique:categories,name,'.$category->id,
            'icon' => 'nullable|string|max:255',
        ]);

        return response()->json($this->categories->update($category, $data));
    }

    public function destroy(int $id)
    {
        $category = $this->categories->findOrFail($id);

        if ($category->books()->exists()) {
            return response()->json([
                'message' => 'This category is still used by songbooks.',
            ], 422);
        }

        $this->categories->delete($category);

        return response()->json(['message' => 'Category deleted successfully.']);
    }
}
