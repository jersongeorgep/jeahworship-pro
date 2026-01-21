<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;   // <<< REQUIRED LINE
use App\Models\CenterFaithhome;
use Illuminate\Http\Request;

class CenterFaithhomeApiController extends Controller
{
    public function index()
    {
        return response()->json(CenterFaithhome::all());
    }

    public function store(Request $request)
    {
        $request->validate([
            'center_code' => 'required|string|max:11',
            'centerName'  => 'required|string|max:255',
        ]);

        $center = CenterFaithhome::create($request->all());

        return response()->json([
            'message' => 'Center created successfully',
            'data'    => $center
        ], 201);
    }

    public function show($id)
    {
        $center = CenterFaithhome::find($id);

        if (!$center) {
            return response()->json(['message' => 'Center not found'], 404);
        }

        return response()->json($center);
    }

    public function update(Request $request, $id)
    {
        $center = CenterFaithhome::find($id);

        if (!$center) {
            return response()->json(['message' => 'Center not found'], 404);
        }

        $request->validate([
            'center_code' => 'nullable|string|max:11',
            'centerName'  => 'nullable|string|max:255',
        ]);

        $center->update($request->all());

        return response()->json([
            'message' => 'Center updated successfully',
            'data'    => $center
        ]);
    }

    public function destroy($id)
    {
        $center = CenterFaithhome::find($id);

        if (!$center) {
            return response()->json(['message' => 'Center not found'], 404);
        }

        $center->delete();

        return response()->json(['message' => 'Center deleted successfully']);
    }
    
    public function localFaithhomes($id)
    {
        $center = CenterFaithhome::with('localFaithhomes')->find($id);

        if (!$center) {
            return response()->json(['message' => 'Center not found'], 404);
        }

        return response()->json([
            'center_id' => $center->id,
            'centerName' => $center->centerName,
            'local_faithhomes' => $center->localFaithhomes
        ]);
    }
}
