<?php

namespace App\Services\Marketplace\Data;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

/**
 * The full price breakdown of a cart or a checkout.
 *
 * The totals describe what the buyer pays while the seller buckets describe
 * how that money is split between the sellers and the platform.
 */
class PriceQuote implements Arrayable, JsonSerializable
{
    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    /** @var array<int, array<string, mixed>> */
    public array $sellers = [];

    public float $subtotal = 0.0;

    public float $discount = 0.0;

    public float $shipping = 0.0;

    public float $buyerFee = 0.0;

    public float $tax = 0.0;

    public float $total = 0.0;

    public ?string $couponCode = null;

    public string $currency = 'INR';

    public function toArray(): array
    {
        return [
            'currency' => $this->currency,
            'subtotal' => round($this->subtotal, 2),
            'discount' => round($this->discount, 2),
            'shipping' => round($this->shipping, 2),
            'buyer_fee' => round($this->buyerFee, 2),
            'tax' => round($this->tax, 2),
            'total' => round($this->total, 2),
            'coupon_code' => $this->couponCode,
            'items' => $this->items,
            'sellers' => $this->sellers,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * The bucket of a single seller.
     *
     * @return array<string, mixed>|null
     */
    public function seller(int $sellerId): ?array
    {
        return $this->sellers[$sellerId] ?? null;
    }
}
