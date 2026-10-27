<?php

namespace App\Http\Controllers\Admin\Api;

use App\Contracts\Repositories\LanguageRepositoryInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    public function __construct(private readonly LanguageRepositoryInterface $languages)
    {
    }

    public function index()
    {
        return response()->json(['data' => $this->languages->options()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'cate_name' => 'required|string|max:255|unique:jeah_category,cate_name',
            'status' => 'nullable|boolean',
        ]);

        $data['status'] = (int) $request->input('status', 1);

        return response()->json($this->languages->create($data), 201);
    }

    public function update(Request $request, int $id)
    {
        $language = $this->languages->findOrFail($id);

        $data = $request->validate([
            'cate_name' => 'sometimes|required|string|max:255|unique:jeah_category,cate_name,'.$language->id,
            'status' => 'nullable|boolean',
        ]);

        if (array_key_exists('status', $data)) {
            $data['status'] = (int) $request->input('status', 1);
        }

        return response()->json($this->languages->update($language, $data));
    }

    public function destroy(int $id)
    {
        $language = $this->languages->findOrFail($id);

        if (\App\Models\JeahBook::query()->where('cate_id', $language->id)->exists()) {
            return response()->json([
                'message' => 'This language is still used by songbooks.',
            ], 422);
        }

        $this->languages->delete($language);

        return response()->json(['message' => 'Language deleted successfully.']);
    }
}
