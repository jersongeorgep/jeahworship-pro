<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::where('status', 'approved');
        
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        return response()->json($query->paginate(10));
    }

    public function vendorProducts()
    {
        $user = Auth::user();
        if (!$user->is_vendor) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $products = Product::where('vendor_id', $user->id)->get();
        return response()->json($products);
    }

    public function adminProducts()
    {
        // Assuming admin role check is handled by middleware
        return response()->json(Product::with('vendor')->paginate(10));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric',
            'stock' => 'required|integer',
            'category' => 'required|string',
            'description' => 'nullable|string',
            'image' => 'nullable|string', // URL or base64
        ]);

        $product = Product::create([
            'vendor_id' => Auth::id(),
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock,
            'category' => $request->category,
            'image' => $request->image,
            'status' => 'pending', // Always pending until admin approves
        ]);

        return response()->json(['message' => 'Product submitted for approval', 'data' => $product], 201);
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        if ($product->vendor_id !== Auth::id() && !Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $product->update($request->all());

        return response()->json(['message' => 'Product updated successfully', 'data' => $product]);
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        if ($product->vendor_id !== Auth::id() && !Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $product->delete();
        return response()->json(['message' => 'Product deleted successfully']);
    }

    public function updateStatus(Request $request, $id)
    {
        // Only admin should reach here (via middleware)
        $request->validate([
            'status' => 'required|in:approved,rejected,pending',
        ]);

        $product = Product::findOrFail($id);
        $product->status = $request->status;
        $product->save();

        return response()->json(['message' => 'Product status updated', 'data' => $product]);
    }
}
