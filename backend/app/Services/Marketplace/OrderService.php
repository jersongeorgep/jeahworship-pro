<?php

namespace App\Services\Marketplace;

use App\Exceptions\MarketplaceException;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Refund;
use App\Models\User;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentGatewayManager;
use Illuminate\Support\Facades\DB;

/**
 * The life cycle of a seller order.
 *
 * pending -> accepted -> processing -> shipped -> delivered
 *
 * A seller may reject or a buyer may cancel while the order is still
 * pending. Every transition is written to the order timeline and triggers a
 * notification.
 */
class OrderService
{
    public function __construct(
        private readonly WalletService $wallet,
        private readonly PaymentGatewayManager $payments,
        private readonly MarketplaceNotificationService $notifications,
        private readonly SettlementService $settlement,
    ) {}

    /**
     * The seller accepts the order.
     */
    public function accept(Order $order, User $seller): Order
    {
        $this->assertSeller($order, $seller);
        $this->assertStatus($order, [Order::STATUS_PENDING], 'accept');

        $order->update([
            'status' => Order::STATUS_ACCEPTED,
            'accepted_at' => now(),
        ]);

        $this->event($order, $seller, 'order_accepted', 'The seller accepted the order.');
        $this->notifyBuyer($order, 'Your order was accepted', 'The seller accepted your order and will start preparing it.');

        return $order->refresh();
    }

    /**
     * The seller rejects the order.
     */
    public function reject(Order $order, User $seller, string $reason): Order
    {
        $this->assertSeller($order, $seller);
        $this->assertStatus($order, [Order::STATUS_PENDING], 'reject');

        DB::transaction(function () use ($order, $seller, $reason) {
            $order->update([
                'status' => Order::STATUS_REJECTED,
                'rejected_at' => now(),
                'rejection_reason' => $reason,
                'settlement_status' => Order::SETTLEMENT_NOT_ELIGIBLE,
            ]);

            $this->event($order, $seller, 'order_rejected', $reason);
            $this->refund($order, 'The seller rejected the order: '.$reason);
        });

        $this->notifyBuyer($order, 'Your order was rejected', 'The seller rejected your order. The amount will be refunded.');

        return $order->refresh();
    }

    /**
     * The seller starts preparing the order.
     */
    public function markProcessing(Order $order, User $seller): Order
    {
        $this->assertSeller($order, $seller);
        $this->assertStatus($order, [Order::STATUS_ACCEPTED], 'process');

        $order->update(['status' => Order::STATUS_PROCESSING]);

        $this->event($order, $seller, 'order_processing', 'The seller started processing the order.');
        $this->notifyBuyer($order, 'Your order is being prepared', 'The seller started preparing your order.');

        return $order->refresh();
    }

    /**
     * The seller ships the order.
     *
     * @param  array<string, mixed>  $tracking
     */
    public function ship(Order $order, User $seller, array $tracking = []): Order
    {
        $this->assertSeller($order, $seller);
        $this->assertStatus($order, [Order::STATUS_ACCEPTED, Order::STATUS_PROCESSING], 'ship');

        $order->update([
            'status' => Order::STATUS_SHIPPED,
            'shipped_at' => now(),
            'carrier' => $tracking['carrier'] ?? $order->carrier,
            'tracking_number' => $tracking['tracking_number'] ?? $order->tracking_number,
            'tracking_url' => $tracking['tracking_url'] ?? $order->tracking_url,
        ]);

        $this->event($order, $seller, 'order_shipped', 'The seller shipped the order.', $tracking);
        $this->notifyBuyer($order, 'Your order was shipped', 'Your order is on its way.');

        return $order->refresh();
    }

    /**
     * The seller confirms the delivery.
     */
    public function deliver(Order $order, User $seller): Order
    {
        $this->assertSeller($order, $seller);
        $this->assertStatus($order, [Order::STATUS_SHIPPED], 'deliver');

        $order->update([
            'status' => Order::STATUS_DELIVERED,
            'delivered_at' => now(),
        ]);

        $this->event($order, $seller, 'order_delivered', 'The order was delivered.');
        $this->settlement->scheduleRelease($order->refresh());
        $this->notifyBuyer($order, 'Your order was delivered', 'Your order has been delivered. Please confirm if everything is fine.');

        return $order->refresh();
    }

    /**
     * The buyer cancels the order.
     */
    public function cancelByBuyer(Order $order, User $buyer, string $reason): Order
    {
        if ((int) $order->user_id !== (int) $buyer->getKey()) {
            throw MarketplaceException::make('This order belongs to another buyer.', [], 403);
        }

        $this->assertStatus($order, [Order::STATUS_PENDING, Order::STATUS_ACCEPTED, Order::STATUS_PROCESSING], 'cancel');

        $window = (int) config('marketplace.settlement.cancellation_window_hours', 24);

        if ($order->created_at && now()->diffInHours($order->created_at) > $window) {
            throw MarketplaceException::make(
                "This order can no longer be cancelled. Please raise a return request instead.",
                ['cancellation_window_hours' => $window],
            );
        }

        DB::transaction(function () use ($order, $buyer, $reason) {
            $order->update([
                'status' => Order::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => 'buyer',
                'cancel_reason' => $reason,
                'settlement_status' => Order::SETTLEMENT_NOT_ELIGIBLE,
            ]);

            $this->event($order, $buyer, 'order_cancelled', $reason);
            $this->refund($order, 'The buyer cancelled the order: '.$reason);
        });

        $this->notifySeller($order, 'An order was cancelled', 'The buyer cancelled order '.$order->order_number.'.');

        return $order->refresh();
    }

    /**
     * The buyer asks to return a delivered order.
     */
    public function requestReturn(Order $order, User $buyer, string $reason): Order
    {
        if ((int) $order->user_id !== (int) $buyer->getKey()) {
            throw MarketplaceException::make('This order belongs to another buyer.', [], 403);
        }

        $this->assertStatus($order, [Order::STATUS_DELIVERED], 'return');

        $window = (int) config('marketplace.settlement.return_window_days', 7);

        if ($order->delivered_at && now()->diffInDays($order->delivered_at) > $window) {
            throw MarketplaceException::make(
                "The return window of {$window} day(s) has passed.",
                ['return_window_days' => $window],
            );
        }

        $order->update([
            'status' => Order::STATUS_RETURNED,
            'return_requested_at' => now(),
            'return_reason' => $reason,
        ]);

        $this->event($order, $buyer, 'return_requested', $reason);
        $this->notifySeller($order, 'A return was requested', 'The buyer asked to return order '.$order->order_number.'.');

        return $order->refresh();
    }

    /**
     * Refund a paid order and take the money back from the seller.
     */
    public function refund(Order $order, string $reason): ?Refund
    {
        if (! $order->isPaid()) {
            return null;
        }

        $paymentTransaction = $order->checkout?->paymentTransactions()->latest('id')->first();
        $gatewayReference = $paymentTransaction?->gateway_payment_id ?: $order->payment_reference;

        $amount = $this->buyerPaidAmount($order);

        if ($gatewayReference && $amount > 0) {
            try {
                $result = $this->payments->driver()->refund($gatewayReference, $amount, [
                    'order_id' => $order->getKey(),
                    'order_number' => $order->order_number,
                ]);

                if ($result->isFailed()) {
                    return null;
                }
            } catch (PaymentException) {
                // The refund is recorded as failed so an administrator can
                // settle it manually.
                return $this->recordRefund($order, $amount, $reason, 'failed');
            }
        }

        $refund = $this->recordRefund($order, $amount, $reason, 'completed');

        $this->reverseSellerEarnings($order);

        $order->update([
            'payment_status' => Order::PAYMENT_REFUNDED,
            'refunded_amount' => $amount,
            'refunded_at' => now(),
            'settlement_status' => Order::SETTLEMENT_NOT_ELIGIBLE,
        ]);

        return $refund;
    }

    /**
     * The part of the checkout total that belongs to this order.
     */
    public function buyerPaidAmount(Order $order): float
    {
        $checkout = $order->checkout;

        if (! $checkout) {
            return (float) $order->total_amount;
        }

        $gross = (float) $checkout->subtotal - (float) $checkout->discount_amount + (float) $checkout->shipping_amount;
        $fees = (float) $checkout->buyer_fee_amount + (float) $checkout->tax_amount;

        if ($gross <= 0) {
            return (float) $order->total_amount;
        }

        return round((float) $order->total_amount + $fees * ((float) $order->total_amount / $gross), 2);
    }

    /**
     * Take the earnings of the seller back after a refund.
     */
    private function reverseSellerEarnings(Order $order): void
    {
        $seller = $order->seller;

        if (! $seller) {
            return;
        }

        $payout = (float) $order->seller_payout_amount;

        if ($payout <= 0) {
            return;
        }

        $bucket = in_array($order->settlement_status, [Order::SETTLEMENT_AVAILABLE, Order::SETTLEMENT_SETTLED], true)
            ? WalletService::BUCKET_AVAILABLE
            : WalletService::BUCKET_PENDING;

        try {
            $this->wallet->debit(
                $seller,
                $payout,
                'refund_debit',
                $bucket,
                'order',
                $order->getKey(),
                'Reversal for refunded order '.$order->order_number,
                ['order_number' => $order->order_number],
            );
        } catch (MarketplaceException) {
            // The balance was already spent; the administrator settles it.
        }
    }

    /**
     * Store a refund request.
     */
    private function recordRefund(Order $order, float $amount, string $reason, string $status): Refund
    {
        return Refund::create([
            'order_id' => $order->getKey(),
            'requested_by' => $order->user_id,
            'amount' => $amount,
            'reason' => $reason,
            'status' => $status,
            'requested_at' => now(),
            'resolved_at' => $status === 'completed' ? now() : null,
        ]);
    }

    /**
     * Record a transition on the order timeline.
     *
     * @param  array<string, mixed>  $meta
     */
    private function event(Order $order, ?User $actor, string $type, string $description, array $meta = []): void
    {
        OrderEvent::create([
            'order_id' => $order->getKey(),
            'actor_id' => $actor?->getKey(),
            'type' => $type,
            'description' => $description,
            'meta' => $meta ?: null,
        ]);
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private function assertStatus(Order $order, array $allowed, string $action): void
    {
        if (! in_array($order->status, $allowed, true)) {
            throw MarketplaceException::make(
                "An order with status [{$order->status}] cannot be {$action}ed.",
                ['status' => $order->status, 'allowed' => $allowed],
            );
        }
    }

    private function assertSeller(Order $order, User $seller): void
    {
        if ((int) $order->seller_id !== (int) $seller->getKey()) {
            throw MarketplaceException::make('This order belongs to another seller.', [], 403);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function notifyBuyer(Order $order, string $title, string $body, array $data = []): void
    {
        $buyer = $order->user;

        if ($buyer) {
            $this->notifications->orderUpdated($buyer, $title, $body, $data + [
                'order_id' => $order->getKey(),
                'order_number' => $order->order_number,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function notifySeller(Order $order, string $title, string $body, array $data = []): void
    {
        $seller = $order->seller;

        if ($seller) {
            $this->notifications->saleUpdated($seller, $title, $body, $data + [
                'order_id' => $order->getKey(),
                'order_number' => $order->order_number,
            ]);
        }
    }
}
