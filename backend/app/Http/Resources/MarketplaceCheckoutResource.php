<?php

namespace App\Http\Resources;

use App\Models\Checkout;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes a checkout for the buyer.
 */
class MarketplaceCheckoutResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Checkout $checkout */
        $checkout = $this->resource;

        return [
            'id' => $checkout->id,
            'reference' => $checkout->reference,
            'status' => $checkout->status,
            'currency' => (string) config('marketplace.currency', 'INR'),
            'subtotal' => (float) $checkout->subtotal,
            'discount_amount' => (float) $checkout->discount_amount,
            'shipping_amount' => (float) $checkout->shipping_amount,
            'buyer_fee_amount' => (float) $checkout->buyer_fee_amount,
            'tax_amount' => (float) $checkout->tax_amount,
            'total_amount' => (float) $checkout->total_amount,
            'coupon_code' => $checkout->coupon_code,
            'payment_method' => $checkout->payment_method,
            'payment_reference' => $checkout->payment_reference,
            'address' => $checkout->address_snapshot,
            'notes' => $checkout->notes,
            'paid_at' => $checkout->paid_at?->toIso8601String(),
            'expires_at' => $checkout->expires_at?->toIso8601String(),
            'created_at' => $checkout->created_at?->toIso8601String(),
            'orders' => $this->whenLoaded('orders', fn () => MarketplaceOrderResource::collection($checkout->orders)->resolve($request), []),
        ];
    }
}
