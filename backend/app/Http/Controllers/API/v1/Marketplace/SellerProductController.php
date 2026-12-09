<?php

namespace App\Http\Controllers\API\v1\Marketplace;

use App\Http\Controllers\Controller;
use App\Http\Resources\MarketplaceProductResource;
use App\Models\Product;
use App\Services\Marketplace\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerProductController extends Controller
{
    public function __construct(private readonly ProductService $products) {}

    /**
     * GET /api/v1/marketplace/seller/products — the listings of the seller.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => 'nullable|string|in:pending,approved,rejected,suspended',
            'search' => 'nullable|string|max:255',
            'per_page' => 'nullable|integer|min:1|max:60',
        ]);

        $products = Product::query()
            ->ownedBy((int) $request->user()->getKey())
            ->with(['media', 'variations'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->latest('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        $products->setCollection(
            collect(
                MarketplaceProductResource::collection($products->getCollection())->resolve($request)
            )->values()
        );

        return response()->json($products);
    }

    /**
     * POST /api/v1/marketplace/seller/products
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateProduct($request);

        $product = $this->products->store($request->user(), $data);

        if ($request->hasFile('images')) {
            $this->products->syncMedia($product, $request->file('images'));
        }

        return response()->json(['product' => new MarketplaceProductResource($product->refresh()->load(['media', 'variations']))], 201);
    }

    /**
     * PATCH /api/v1/marketplace/seller/products/{product}
     */
    public function update(Request $request, Product $product): JsonResponse
    {
        $data = $this->validateProduct($request, false);

        $product = $this->products->update($request->user(), $product, $data);

        if ($request->hasFile('images')) {
            $this->products->syncMedia($product, $request->file('images'));
        }

        return response()->json(['product' => new MarketplaceProductResource($product->refresh()->load(['media', 'variations']))]);
    }

    /**
     * DELETE /api/v1/marketplace/seller/products/{product}
     */
    public function destroy(Request $request, Product $product): JsonResponse
    {
        $this->products->destroy($request->user(), $product);

        return response()->json(['message' => 'The listing was removed.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, bool $creating = true): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'name' => $required.'|string|max:255',
            'description' => 'nullable|string|max:5000',
            'price' => $required.'|numeric|min:0|max:99999999',
            'stock' => 'nullable|integer|min:0',
            'category' => 'nullable|string|max:255',
            'marketplace_category_id' => 'nullable|integer|exists:marketplace_categories,id',
            'subcategory_id' => 'nullable|integer|exists:marketplace_categories,id',
            'sku' => 'nullable|string|max:100',
            'brand' => 'nullable|string|max:255',
            'condition' => 'nullable|string|in:new,used,refurbished',
            'condition_notes' => 'nullable|string|max:2000',
            'shipping_fee' => 'nullable|numeric|min:0',
            'free_shipping_threshold' => 'nullable|numeric|min:0',
            'is_returnable' => 'nullable|boolean',
            'return_window_days' => 'nullable|integer|min:0|max:90',
            'weight_kg' => 'nullable|numeric|min:0',
            'image' => 'nullable|string|max:255',
            'images' => 'nullable|array|max:6',
            'images.*' => 'image|mimes:jpeg,jpg,png,webp',
            'variations' => 'nullable|array|max:20',
            'variations.*.name' => 'nullable|string|max:64',
            'variations.*.value' => 'nullable|string|max:64',
            'variations.*.sku' => 'nullable|string|max:100',
            'variations.*.price' => 'nullable|numeric|min:0',
            'variations.*.stock' => 'nullable|integer|min:0',
            'variations.*.is_active' => 'nullable|boolean',
        ]);
    }
}
