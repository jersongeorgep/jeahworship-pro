<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes a marketplace listing for the buyer facing app.
 */
class MarketplaceProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Product $product */
        $product = $this->resource;

        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'description' => $product->description,
            'price' => (float) $product->price,
            'stock' => (int) $product->stock,
            'sku' => $product->sku,
            'brand' => $product->brand,
            'condition' => $product->condition,
            'condition_notes' => $product->condition_notes,
            'status' => $product->status,
            'is_published' => (bool) $product->is_published,
            'shipping_fee' => (float) $product->shipping_fee,
            'free_shipping_threshold' => $product->free_shipping_threshold !== null
                ? (float) $product->free_shipping_threshold
                : null,
            'is_returnable' => (bool) $product->is_returnable,
            'return_window_days' => (int) $product->return_window_days,
            'rating_average' => (float) $product->rating_average,
            'rating_count' => (int) $product->rating_count,
            'sold_count' => (int) $product->sold_count,
            'image' => $product->image,
            'category' => $product->category,
            'marketplace_category' => $this->whenLoaded('marketplaceCategory', fn () => $product->marketplaceCategory ? [
                'id' => $product->marketplaceCategory->id,
                'name' => $product->marketplaceCategory->name,
                'slug' => $product->marketplaceCategory->slug,
            ] : null),
            'subcategory' => $this->whenLoaded('subcategory', fn () => $product->subcategory ? [
                'id' => $product->subcategory->id,
                'name' => $product->subcategory->name,
            ] : null),
            'is_official' => $this->whenLoaded('vendor', fn () => (bool) (
                $product->vendor?->sellerProfile?->is_platform ?? false
            )),
            'seller' => $this->whenLoaded('vendor', fn () => $product->vendor ? [
                'id' => $product->vendor->id,
                'name' => $product->vendor->name,
                'is_official' => (bool) ($product->vendor->sellerProfile?->is_platform ?? false),
            ] : null),
            'media' => $this->whenLoaded('media', fn () => $product->media->map(fn ($media) => [
                'id' => $media->id,
                'url' => $media->url,
                'is_primary' => (bool) $media->is_primary,
                'position' => (int) $media->position,
            ])->values()->all(), []),
            'variations' => $this->whenLoaded('variations', fn () => $product->variations->map(fn ($variation) => [
                'id' => $variation->id,
                'name' => $variation->name,
                'value' => $variation->value,
                'price' => $variation->price !== null ? (float) $variation->price : null,
                'stock' => (int) $variation->stock,
                'is_active' => (bool) $variation->is_active,
            ])->values()->all(), []),
            'reviews' => $this->whenLoaded('reviews', fn () => $product->reviews->map(fn ($review) => [
                'id' => $review->id,
                'rating' => (int) $review->rating,
                'title' => $review->title,
                'body' => $review->body,
                'user' => $review->user?->name,
                'created_at' => $review->created_at?->toIso8601String(),
            ])->values()->all(), []),
            'created_at' => $product->created_at?->toIso8601String(),
            'updated_at' => $product->updated_at?->toIso8601String(),
        ];
    }
}
