<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\LocalFh;
use Illuminate\Http\Request;

class LocalFhApiController extends Controller
{
    public function index()
    {
        return response()->json(LocalFh::all());
    }

    public function store(Request $request)
    {
        $request->validate([
            'center_id' => 'required|integer',
            'code' => 'required|string|max:10',
            'localName' => 'required|string|max:255',
            'address' => 'nullable|string',
            'contact' => 'nullable|string|max:255',
        ]);

        $local = LocalFh::create($request->all());

        return response()->json([
            'message' => 'Local Faithhome created successfully',
            'data'    => $local
        ], 201);
    }

    public function show($id)
    {
        $local = LocalFh::find($id);

        if (!$local) {
            return response()->json(['message' => 'Local Faithhome not found'], 404);
        }

        return response()->json($local);
    }

    public function update(Request $request, $id)
    {
        $local = LocalFh::find($id);

        if (!$local) {
            return response()->json(['message' => 'Local Faithhome not found'], 404);
        }

        $request->validate([
            'center_id' => 'nullable|integer',
            'code' => 'nullable|string|max:10',
            'localName' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'contact' => 'nullable|string|max:255',
        ]);

        $local->update($request->all());

        return response()->json([
            'message' => 'Local Faithhome updated successfully',
            'data'    => $local
        ]);
    }

    public function destroy($id)
    {
        $local = LocalFh::find($id);

        if (!$local) {
            return response()->json(['message' => 'Local Faithhome not found'], 404);
        }

        $local->delete();

        return response()->json(['message' => 'Local Faithhome deleted successfully']);
    }
}
