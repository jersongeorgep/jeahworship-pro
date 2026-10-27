<?php

namespace App\Services\Marketplace;

use App\Exceptions\MarketplaceException;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\ProductVariation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The listing life cycle of a seller.
 *
 * A listing is created as pending, goes through a review and is only visible
 * in the catalogue once an administrator approved it. A published listing can
 * be suspended without being deleted.
 */
class ProductService
{
    public function __construct(
        private readonly MarketplaceNotificationService $notifications,
        private readonly SellerService $sellers,
    ) {}

    /**
     * Create a listing for a seller.
     *
     * @param  array<string, mixed>  $data
     */
    public function store(User $seller, array $data): Product
    {
        $this->assertSellerCanSell($seller);

        return $this->create($seller, $data, (bool) config('marketplace.products.require_approval', true), null);
    }

    /**
     * Create a listing for the official Jeah Worship store.
     *
     * The platform is its own reviewer, so these listings go live immediately.
     *
     * @param  array<string, mixed>  $data
     */
    public function storeOfficial(array $data, User $admin): Product
    {
        $seller = $this->sellers->platform()->user;

        throw_unless($seller, MarketplaceException::make('The platform store is not available.'));

        return $this->create($seller, $data, false, $admin);
    }

    /**
     * Update a listing owned by the official store.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateOfficial(Product $product, array $data, User $admin): Product
    {
        $this->assertOfficial($product);

        return $this->update($product->vendor, $product, $data, keepApproved: true, approver: $admin);
    }

    /**
     * Remove a listing owned by the official store.
     */
    public function destroyOfficial(Product $product): void
    {
        $this->assertOfficial($product);

        $this->destroy($product->vendor, $product);
    }

    public function isOfficial(Product $product): bool
    {
        return (bool) $product->vendor?->sellerProfile?->isPlatform();
    }

    public function assertOfficial(Product $product): void
    {
        if (! $this->isOfficial($product)) {
            throw MarketplaceException::make('Only official Jeah Worship listings can be managed here.', [], 403);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function create(User $seller, array $data, bool $requiresApproval, ?User $approver): Product
    {
        $product = new Product([
            'vendor_id' => $seller->getKey(),
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'stock' => $data['stock'] ?? 0,
            'category' => $data['category'] ?? null,
            'image' => $data['image'] ?? null,
            'slug' => $this->uniqueSlug($data['name']),
            'marketplace_category_id' => $data['marketplace_category_id'] ?? null,
            'subcategory_id' => $data['subcategory_id'] ?? null,
            'sku' => $data['sku'] ?? null,
            'brand' => $data['brand'] ?? null,
            'condition' => $data['condition'] ?? 'new',
            'condition_notes' => $data['condition_notes'] ?? null,
            'is_active' => true,
            'is_published' => ! $requiresApproval,
            'shipping_fee' => $data['shipping_fee'] ?? 0,
            'free_shipping_threshold' => $data['free_shipping_threshold'] ?? null,
            'is_returnable' => $data['is_returnable'] ?? true,
            'return_window_days' => $data['return_window_days'] ?? (int) config('marketplace.settlement.return_window_days', 7),
            'weight_kg' => $data['weight_kg'] ?? null,
            'status' => $requiresApproval ? Product::STATUS_PENDING : Product::STATUS_APPROVED,
            'approved_at' => $requiresApproval ? null : now(),
            'approved_by' => $requiresApproval ? null : $approver?->getKey(),
        ]);

        $product->save();

        if (! empty($data['variations'])) {
            $this->syncVariations($product, $data['variations']);
        }

        return $product->refresh();
    }

    /**
     * Update a listing owned by the seller.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(
        User $seller,
        Product $product,
        array $data,
        bool $keepApproved = false,
        ?User $approver = null,
    ): Product {
        $this->assertOwner($seller, $product);

        $attributes = [];

        foreach ([
            'name', 'description', 'price', 'stock', 'category', 'marketplace_category_id',
            'subcategory_id', 'sku', 'brand', 'condition', 'condition_notes', 'shipping_fee',
            'free_shipping_threshold', 'is_returnable', 'return_window_days', 'weight_kg', 'image',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                $attributes[$field] = $data[$field];
            }
        }

        if (isset($attributes['name'])) {
            $attributes['slug'] = $this->uniqueSlug($attributes['name'], $product->getKey());
        }

        // A material change sends the listing back for review, unless the
        // platform store edits its own listing.
        if (! $keepApproved && $this->needsReview($attributes) && $product->status === Product::STATUS_APPROVED) {
            $attributes['status'] = Product::STATUS_PENDING;
            $attributes['approved_at'] = null;
        }

        if ($keepApproved) {
            $attributes['status'] = Product::STATUS_APPROVED;
            $attributes['is_published'] = true;
            $attributes['approved_at'] = $product->approved_at ?? now();
            $attributes['approved_by'] = $product->approved_by ?? $approver?->getKey();
            $attributes['suspended_at'] = null;
            $attributes['rejection_reason'] = null;
        }

        $product->update($attributes);

        if (array_key_exists('variations', $data)) {
            $this->syncVariations($product, $data['variations']);
        }

        return $product->refresh();
    }

    /**
     * Remove a listing of the seller.
     */
    public function destroy(User $seller, Product $product): void
    {
        $this->assertOwner($seller, $product);

        foreach ($product->media as $media) {
            Storage::disk($media->disk ?: 'public')->delete($media->path);
            $media->delete();
        }

        $product->delete();
    }

    /**
     * Approve a listing.
     */
    public function approve(Product $product, User $admin): Product
    {
        $product->update([
            'status' => Product::STATUS_APPROVED,
            'is_published' => true,
            'approved_at' => now(),
            'approved_by' => $admin->getKey(),
            'rejection_reason' => null,
            'suspended_at' => null,
        ]);

        $this->notifications->saleUpdated(
            $product->vendor,
            'Your listing was approved',
            "\"{$product->name}\" is now live in the marketplace.",
            ['product_id' => $product->getKey()],
        );

        return $product->refresh();
    }

    /**
     * Reject a listing.
     */
    public function reject(Product $product, User $admin, string $reason): Product
    {
        $product->update([
            'status' => Product::STATUS_REJECTED,
            'rejection_reason' => $reason,
            'is_published' => false,
            'approved_at' => null,
            'approved_by' => $admin->getKey(),
        ]);

        $this->notifications->saleUpdated(
            $product->vendor,
            'Your listing was rejected',
            "\"{$product->name}\" was rejected: {$reason}",
            ['product_id' => $product->getKey()],
        );

        return $product->refresh();
    }

    /**
     * Suspend a live listing.
     */
    public function suspend(Product $product, User $admin, string $reason): Product
    {
        $product->update([
            'status' => Product::STATUS_SUSPENDED,
            'suspended_at' => now(),
            'rejection_reason' => $reason,
            'is_published' => false,
        ]);

        $this->notifications->saleUpdated(
            $product->vendor,
            'Your listing was suspended',
            "\"{$product->name}\" was suspended: {$reason}",
            ['product_id' => $product->getKey()],
        );

        return $product->refresh();
    }

    /**
     * Store the uploaded images of a listing.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function syncMedia(Product $product, array $files): void
    {
        $maxImages = (int) config('marketplace.products.max_images', 6);
        $maxSize = (int) config('marketplace.products.max_image_size_kb', 4096);

        $existing = $product->media()->count();

        if ($existing + count($files) > $maxImages) {
            throw MarketplaceException::make("A listing may have at most {$maxImages} images.", [
                'max_images' => $maxImages,
            ]);
        }

        foreach (array_values($files) as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            if ($file->getSize() > $maxSize * 1024) {
                throw MarketplaceException::make("An image may not be larger than {$maxSize} KB.", [
                    'max_image_size_kb' => $maxSize,
                ]);
            }

            $path = $file->store('products', 'public');

            ProductMedia::create([
                'product_id' => $product->getKey(),
                'path' => $path,
                'disk' => 'public',
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'position' => $existing + $index,
                'is_primary' => $existing + $index === 0,
            ]);
        }
    }

    /**
     * Replace the variations of a listing.
     *
     * @param  array<int, array<string, mixed>>  $variations
     */
    public function syncVariations(Product $product, array $variations): void
    {
        $product->variations()->delete();

        foreach (array_values($variations) as $index => $variation) {
            ProductVariation::create([
                'product_id' => $product->getKey(),
                'name' => $variation['name'] ?? 'Option',
                'value' => $variation['value'] ?? (string) ($index + 1),
                'sku' => $variation['sku'] ?? null,
                'price' => $variation['price'] ?? null,
                'stock' => (int) ($variation['stock'] ?? 0),
                'is_active' => (bool) ($variation['is_active'] ?? true),
                'position' => $index,
            ]);
        }
    }

    /**
     * A listing change that needs a new review.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function needsReview(array $attributes): bool
    {
        foreach (['name', 'description', 'price', 'marketplace_category_id', 'condition'] as $field) {
            if (array_key_exists($field, $attributes)) {
                return true;
            }
        }

        return false;
    }

    private function assertOwner(User $seller, Product $product): void
    {
        if ((int) $product->vendor_id !== (int) $seller->getKey()) {
            throw MarketplaceException::make('This listing belongs to another seller.', [], 403);
        }
    }

    /**
     * A seller needs an approved seller profile before listing.
     */
    private function assertSellerCanSell(User $seller): void
    {
        if (! config('marketplace.seller.require_approval', true)) {
            return;
        }

        $profile = $seller->sellerProfile;

        if (! $profile || ! $profile->isApproved()) {
            throw MarketplaceException::make('Your seller account is not approved yet.');
        }
    }

    /**
     * A slug that is unique across the catalogue.
     */
    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'listing';
        $slug = $base;
        $suffix = 1;

        while (Product::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $suffix++;
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }
}
