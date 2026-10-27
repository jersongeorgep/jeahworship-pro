<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'vendor_id',
        'name',
        'description',
        'price',
        'stock',
        'category',
        'image',
        'status',
        'slug',
        'marketplace_category_id',
        'subcategory_id',
        'sku',
        'brand',
        'condition',
        'condition_notes',
        'is_active',
        'is_published',
        'shipping_fee',
        'free_shipping_threshold',
        'is_returnable',
        'return_window_days',
        'weight_kg',
        'approved_at',
        'approved_by',
        'rejection_reason',
        'suspended_at',
        'rating_average',
        'rating_count',
        'sold_count',
        'views',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'free_shipping_threshold' => 'decimal:2',
        'weight_kg' => 'decimal:2',
        'rating_average' => 'decimal:2',
        'stock' => 'integer',
        'rating_count' => 'integer',
        'sold_count' => 'integer',
        'views' => 'integer',
        'return_window_days' => 'integer',
        'is_active' => 'boolean',
        'is_published' => 'boolean',
        'is_returnable' => 'boolean',
        'approved_at' => 'datetime',
        'suspended_at' => 'datetime',
    ];

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function media()
    {
        return $this->hasMany(ProductMedia::class)->orderBy('position');
    }

    public function variations()
    {
        return $this->hasMany(ProductVariation::class)->orderBy('position');
    }

    public function marketplaceCategory()
    {
        return $this->belongsTo(MarketplaceCategory::class, 'marketplace_category_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(MarketplaceCategory::class, 'subcategory_id');
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class);
    }

    public function reports()
    {
        return $this->hasMany(ProductReport::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Only listings that are approved, active and published are visible in
     * the public catalogue.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED)
            ->where('is_active', true)
            ->where('is_published', true);
    }

    public function scopeOwnedBy(Builder $query, int $sellerId): Builder
    {
        return $query->where('vendor_id', $sellerId);
    }

    /**
     * The amount of stock still on offer, taking variations into account.
     */
    public function availableStock(): int
    {
        return (int) $this->stock;
    }

    public function isVisible(): bool
    {
        return $this->status === self::STATUS_APPROVED
            && (bool) $this->is_active
            && (bool) $this->is_published;
    }
}
