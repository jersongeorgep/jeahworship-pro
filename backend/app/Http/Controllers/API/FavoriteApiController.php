<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FavoriteApiController extends Controller
{
    public function index()
    {
        $favorites = Favorite::where('user_id', Auth::id())
            ->with(['chapter.book'])
            ->get();
            
        return response()->json($favorites);
    }

    public function toggle(Request $request)
    {
        $request->validate([
            'chapter_id' => 'required|exists:jeah_chapters,id',
        ]);

        $favorite = Favorite::where('user_id', Auth::id())
            ->where('chapter_id', $request->chapter_id)
            ->first();

        if ($favorite) {
            $favorite->delete();
            return response()->json(['message' => 'Removed from favorites', 'is_favorite' => false]);
        } else {
            Favorite::create([
                'user_id' => Auth::id(),
                'chapter_id' => $request->chapter_id,
            ]);
            return response()->json(['message' => 'Added to favorites', 'is_favorite' => true]);
        }
    }
}
