<?php

namespace App\Http\Controllers\Admin\Api\Marketplace;

use App\Http\Controllers\Controller;
use App\Http\Resources\MarketplaceProductResource;
use App\Models\MarketplaceCategory;
use App\Models\Product;
use App\Services\Marketplace\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $products) {}

    /**
     * GET /api/admin/v1/marketplace/products
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:pending,approved,rejected,suspended',
            'seller_id' => 'nullable|integer|exists:users,id',
            'category_id' => 'nullable|integer|exists:marketplace_categories,id',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $products = Product::query()
            ->with(['media', 'variations', 'vendor.sellerProfile', 'marketplaceCategory'])
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['seller_id'] ?? null, fn ($q, $sellerId) => $q->where('vendor_id', $sellerId))
            ->when($filters['category_id'] ?? null, fn ($q, $categoryId) => $q->where('marketplace_category_id', $categoryId))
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
     * GET /api/admin/v1/marketplace/products/{product}
     */
    public function show(Request $request, Product $product): MarketplaceProductResource
    {
        return new MarketplaceProductResource($product->load(['media', 'variations', 'vendor.sellerProfile', 'marketplaceCategory', 'subcategory']));
    }

    /**
     * POST /api/admin/v1/marketplace/products
     *
     * Create a listing for the official Jeah Worship store. It is published
     * immediately, without going through the moderation queue.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateProduct($request);

        $product = $this->products->storeOfficial($data, $request->user());

        return response()->json([
            'product' => new MarketplaceProductResource($product->load(['media', 'variations', 'vendor.sellerProfile', 'marketplaceCategory'])),
        ], 201);
    }

    /**
     * PUT/PATCH /api/admin/v1/marketplace/products/{product}
     */
    public function update(Request $request, Product $product): JsonResponse
    {
        $data = $this->validateProduct($request, false);

        $product = $this->products->updateOfficial($product, $data, $request->user());

        return response()->json([
            'product' => new MarketplaceProductResource($product->load(['media', 'variations', 'vendor.sellerProfile', 'marketplaceCategory'])),
        ]);
    }

    /**
     * DELETE /api/admin/v1/marketplace/products/{product}
     */
    public function destroy(Product $product): JsonResponse
    {
        $this->products->destroyOfficial($product);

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
            'image' => 'nullable|string|max:500',
            'variations' => 'nullable|array|max:20',
            'variations.*.name' => 'nullable|string|max:64',
            'variations.*.value' => 'nullable|string|max:64',
            'variations.*.sku' => 'nullable|string|max:100',
            'variations.*.price' => 'nullable|numeric|min:0',
            'variations.*.stock' => 'nullable|integer|min:0',
            'variations.*.is_active' => 'nullable|boolean',
        ]);
    }

    /**
     * POST /api/admin/v1/marketplace/products/{product}/approve
     */
    public function approve(Request $request, Product $product): JsonResponse
    {
        $this->products->approve($product, $request->user());

        return response()->json(['product' => new MarketplaceProductResource($product->refresh())]);
    }

    /**
     * POST /api/admin/v1/marketplace/products/{product}/reject
     */
    public function reject(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $this->products->reject($product, $request->user(), $data['reason']);

        return response()->json(['product' => new MarketplaceProductResource($product->refresh())]);
    }

    /**
     * POST /api/admin/v1/marketplace/products/{product}/suspend
     */
    public function suspend(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $this->products->suspend($product, $request->user(), $data['reason']);

        return response()->json(['product' => new MarketplaceProductResource($product->refresh())]);
    }

    /**
     * GET /api/admin/v1/marketplace/categories
     */
    public function categories(Request $request): JsonResponse
    {
        $categories = MarketplaceCategory::query()
            ->with('parent')
            ->orderBy('position')
            ->get()
            ->map(fn (MarketplaceCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'parent_id' => $category->parent_id,
                'position' => (int) $category->position,
                'is_active' => (bool) $category->is_active,
            ]);

        return response()->json(['data' => $categories]);
    }

    /**
     * POST /api/admin/v1/marketplace/categories
     */
    public function storeCategory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'slug' => 'nullable|string|max:120',
            'parent_id' => 'nullable|integer|exists:marketplace_categories,id',
            'description' => 'nullable|string|max:1000',
            'icon' => 'nullable|string|max:255',
            'image' => 'nullable|string|max:255',
            'position' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $category = MarketplaceCategory::create([
            'name' => $data['name'],
            'slug' => $data['slug'] ?? \Illuminate\Support\Str::slug($data['name']),
            'parent_id' => $data['parent_id'] ?? null,
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
            'image' => $data['image'] ?? null,
            'position' => $data['position'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->json(['category' => $category], 201);
    }

    /**
     * PUT /api/admin/v1/marketplace/categories/{category}
     */
    public function updateCategory(Request $request, MarketplaceCategory $category): JsonResponse
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:120',
            'slug' => 'sometimes|string|max:120',
            'parent_id' => 'nullable|integer|exists:marketplace_categories,id',
            'description' => 'nullable|string|max:1000',
            'icon' => 'nullable|string|max:255',
            'image' => 'nullable|string|max:255',
            'position' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $category->update($data);

        return response()->json(['category' => $category->refresh()]);
    }

    /**
     * DELETE /api/admin/v1/marketplace/categories/{category}
     */
    public function destroyCategory(Request $request, MarketplaceCategory $category): JsonResponse
    {
        $category->delete();

        return response()->json(['message' => 'The category was removed.']);
    }
}
