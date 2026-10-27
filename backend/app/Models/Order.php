<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SHIPPED = 'shipped';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_REFUNDED = 'refunded';

    public const PAYMENT_PENDING = 'pending';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_FAILED = 'failed';

    public const PAYMENT_REFUNDED = 'refunded';

    public const PAYMENT_PARTIALLY_REFUNDED = 'partially_refunded';

    public const SETTLEMENT_NOT_ELIGIBLE = 'not_eligible';

    public const SETTLEMENT_PENDING = 'pending';

    public const SETTLEMENT_AVAILABLE = 'available';

    public const SETTLEMENT_SETTLED = 'settled';

    protected $fillable = [
        'user_id',
        'total_amount',
        'status',
        'payment_status',
        'shipping_address',
        'payment_method',
        'transaction_id',
        'order_number',
        'checkout_id',
        'seller_id',
        'subtotal',
        'discount_amount',
        'shipping_amount',
        'buyer_fee_amount',
        'seller_fee_amount',
        'tax_amount',
        'seller_payout_amount',
        'payment_reference',
        'gateway',
        'address_snapshot',
        'payment_payload',
        'carrier',
        'tracking_number',
        'tracking_url',
        'accepted_at',
        'rejected_at',
        'rejection_reason',
        'shipped_at',
        'delivered_at',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
        'settlement_status',
        'settlement_due_at',
        'settled_at',
        'return_requested_at',
        'return_reason',
        'refunded_amount',
        'refunded_at',
        'notes',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'shipping_amount' => 'decimal:2',
        'buyer_fee_amount' => 'decimal:2',
        'seller_fee_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'seller_payout_amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
        'address_snapshot' => 'array',
        'payment_payload' => 'array',
        'accepted_at' => 'datetime',
        'rejected_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'settlement_due_at' => 'datetime',
        'settled_at' => 'datetime',
        'return_requested_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function checkout()
    {
        return $this->belongsTo(Checkout::class);
    }

    public function events()
    {
        return $this->hasMany(OrderEvent::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function disputes()
    {
        return $this->hasMany(Dispute::class);
    }

    public function scopeForSeller(Builder $query, int $sellerId): Builder
    {
        return $query->where('seller_id', $sellerId);
    }

    public function scopeForBuyer(Builder $query, int $buyerId): Builder
    {
        return $query->where('user_id', $buyerId);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_PAID;
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_ACCEPTED,
            self::STATUS_PROCESSING,
        ], true);
    }

    public function canBeShipped(): bool
    {
        return in_array($this->status, [self::STATUS_ACCEPTED, self::STATUS_PROCESSING], true);
    }

    public function canBeDelivered(): bool
    {
        return $this->status === self::STATUS_SHIPPED;
    }
}
