<?php

namespace App\Http\Controllers\Api\v1\Marketplace;

use App\Http\Controllers\Controller;
use App\Http\Resources\MarketplaceProductResource;
use App\Models\MarketplaceCategory;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /**
     * GET /api/v1/marketplace/products — the public catalogue.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'category_id' => 'nullable|integer|exists:marketplace_categories,id',
            'seller_id' => 'nullable|integer|exists:users,id',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'condition' => 'nullable|string|in:new,used,refurbished',
            'in_stock' => 'nullable|boolean',
            'sort' => 'nullable|string|in:newest,price_asc,price_desc,rating,popular',
            'per_page' => 'nullable|integer|min:1|max:60',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = Product::query()
            ->visible()
            ->with(['media', 'variations', 'vendor.sellerProfile', 'marketplaceCategory'])
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($filters['category_id'] ?? null, function ($q, $categoryId) {
                $q->where(function ($inner) use ($categoryId) {
                    $inner->where('marketplace_category_id', $categoryId)
                        ->orWhere('subcategory_id', $categoryId);
                });
            })
            ->when($filters['seller_id'] ?? null, fn ($q, $sellerId) => $q->where('vendor_id', $sellerId))
            ->when($filters['condition'] ?? null, fn ($q, $condition) => $q->where('condition', $condition))
            ->when(isset($filters['min_price']), fn ($q) => $q->where('price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn ($q) => $q->where('price', '<=', $filters['max_price']))
            ->when(($filters['in_stock'] ?? false) === true, fn ($q) => $q->where('stock', '>', 0));

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'rating' => $query->orderByDesc('rating_average'),
            'popular' => $query->orderByDesc('sold_count'),
            default => $query->latest(),
        };

        $perPage = (int) ($filters['per_page'] ?? config('admin.per_page.default', 15));

        return MarketplaceProductResource::collection($query->paginate($perPage)->withQueryString());
    }

    /**
     * GET /api/v1/marketplace/products/{product}
     */
    public function show(Request $request, Product $product): MarketplaceProductResource
    {
        abort_unless($product->isVisible(), 404);

        $product->load(['media', 'variations', 'vendor.sellerProfile', 'marketplaceCategory', 'subcategory']);

        $product->increment('views');

        return new MarketplaceProductResource($product);
    }

    /**
     * GET /api/v1/marketplace/products/{product}/related
     */
    public function related(Request $request, Product $product): AnonymousResourceCollection
    {
        abort_unless($product->isVisible(), 404);

        $related = Product::query()
            ->visible()
            ->where('id', '!=', $product->getKey())
            ->when(
                $product->marketplace_category_id,
                fn ($q, $categoryId) => $q->where('marketplace_category_id', $categoryId),
            )
            ->with(['media', 'vendor.sellerProfile'])
            ->latest()
            ->limit(8)
            ->get();

        return MarketplaceProductResource::collection($related);
    }

    /**
     * GET /api/v1/marketplace/categories — the category tree.
     */
    public function categories(Request $request): \Illuminate\Http\JsonResponse
    {
        $categories = MarketplaceCategory::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('position')])
            ->orderBy('position')
            ->get()
            ->map(fn (MarketplaceCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'icon' => $category->icon,
                'image' => $category->image,
                'position' => $category->position,
                'children' => $category->children->map(fn (MarketplaceCategory $child) => [
                    'id' => $child->id,
                    'name' => $child->name,
                    'slug' => $child->slug,
                ])->values()->all(),
            ]);

        return response()->json(['data' => $categories]);
    }
}
