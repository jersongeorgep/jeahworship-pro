<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Http\Resources\ContentResource;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    /**
     * GET /api/v1/contents
     */
    public function index(Request $request)
    {
        $query = Content::with(['translations', 'category'])->where('is_active', true);

        // Filter by category
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Search by title (via translations)
        if ($request->has('search')) {
            $query->whereHas('translations', function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            });
        }

        // Pagination for infinite scroll
        $contents = $query->latest('last_updated_at')->paginate($request->get('limit', 20));

        return ContentResource::collection($contents);
    }

    /**
     * GET /api/v1/contents/{id}
     */
    public function show($id)
    {
        $content = Content::with(['translations', 'category'])->findOrFail($id);
        return new ContentResource($content);
    }

    /**
     * GET /api/v1/contents/sync
     * Support for offline incremental updates
     */
    public function sync(Request $request)
    {
        $request->validate([
            'last_sync' => 'required|date',
        ]);

        $contents = Content::with(['translations'])
            ->where('last_updated_at', '>', $request->last_sync)
            ->get();

        return ContentResource::collection($contents);
    }
}
