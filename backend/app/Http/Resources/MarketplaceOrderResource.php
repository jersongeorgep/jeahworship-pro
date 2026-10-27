<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes an order for the buyer and the seller.
 */
class MarketplaceOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Order $order */
        $order = $this->resource;

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'settlement_status' => $order->settlement_status,
            'currency' => (string) config('marketplace.currency', 'INR'),
            'subtotal' => (float) $order->subtotal,
            'discount_amount' => (float) $order->discount_amount,
            'shipping_amount' => (float) $order->shipping_amount,
            'buyer_fee_amount' => (float) $order->buyer_fee_amount,
            'seller_fee_amount' => (float) $order->seller_fee_amount,
            'tax_amount' => (float) $order->tax_amount,
            'total_amount' => (float) $order->total_amount,
            'seller_payout_amount' => (float) $order->seller_payout_amount,
            'refunded_amount' => (float) $order->refunded_amount,
            'payment_method' => $order->payment_method,
            'payment_reference' => $order->payment_reference,
            'carrier' => $order->carrier,
            'tracking_number' => $order->tracking_number,
            'tracking_url' => $order->tracking_url,
            'address' => $order->address_snapshot,
            'notes' => $order->notes,
            'rejection_reason' => $order->rejection_reason,
            'cancel_reason' => $order->cancel_reason,
            'return_reason' => $order->return_reason,
            'settlement_due_at' => $order->settlement_due_at?->toIso8601String(),
            'accepted_at' => $order->accepted_at?->toIso8601String(),
            'shipped_at' => $order->shipped_at?->toIso8601String(),
            'delivered_at' => $order->delivered_at?->toIso8601String(),
            'cancelled_at' => $order->cancelled_at?->toIso8601String(),
            'refunded_at' => $order->refunded_at?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
            'seller' => $this->whenLoaded('seller', fn () => $order->seller ? [
                'id' => $order->seller->id,
                'name' => $order->seller->name,
            ] : null),
            'buyer' => $this->whenLoaded('user', fn () => $order->user ? [
                'id' => $order->user->id,
                'name' => $order->user->name,
            ] : null),
            'items' => $this->whenLoaded('items', fn () => $order->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_variation_id' => $item->product_variation_id,
                'product_name' => $item->product_name,
                'variation_name' => $item->variation_name,
                'image' => $item->image,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
                'seller_payout_amount' => (float) $item->seller_payout_amount,
            ])->values()->all(), []),
            'events' => $this->whenLoaded('events', fn () => $order->events->map(fn ($event) => [
                'id' => $event->id,
                'type' => $event->type,
                'description' => $event->description,
                'created_at' => $event->created_at?->toIso8601String(),
            ])->values()->all(), []),
        ];
    }
}
