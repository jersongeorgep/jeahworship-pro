<?php

namespace App\Services\Marketplace;

use App\Exceptions\MarketplaceException;
use App\Models\Address;
use App\Models\Checkout;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use App\Services\Marketplace\Data\PriceQuote;
use App\Services\Payment\PaymentConfig;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentGatewayManager;
use App\Services\Payment\PaymentResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns a cart into a paid order.
 *
 * One checkout is created for the buyer. It fans out into one order per
 * seller so every seller only sees and manages their own part of the
 * purchase.
 */
class CheckoutService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly CartService $cart,
        private readonly PaymentGatewayManager $payments,
        private readonly WalletService $wallet,
        private readonly MarketplaceNotificationService $notifications,
    ) {}

    /**
     * Create a checkout for the current cart.
     *
     * @param  array<string, mixed>  $data
     * @return array{checkout: Checkout, quote: PriceQuote, payment: PaymentResult}
     */
    public function create(User $buyer, array $data = []): array
    {
        $couponCode = $data['coupon_code'] ?? null;
        $quote = $this->pricing->quoteCart($buyer, $couponCode);
        $address = $this->resolveAddress($buyer, $data);

        $checkout = DB::transaction(function () use ($buyer, $quote, $address, $couponCode, $data) {
            $checkout = Checkout::create([
                'reference' => (string) Str::uuid(),
                'buyer_id' => $buyer->getKey(),
                'subtotal' => $quote->subtotal,
                'discount_amount' => $quote->discount,
                'shipping_amount' => $quote->shipping,
                'buyer_fee_amount' => $quote->buyerFee,
                'tax_amount' => $quote->tax,
                'total_amount' => $quote->total,
                'coupon_code' => $couponCode,
                'status' => 'pending',
                'payment_method' => $data['payment_method'] ?? 'online',
                'address_snapshot' => $address,
                'notes' => $data['notes'] ?? null,
                'expires_at' => now()->addMinutes((int) config('marketplace.checkout.expiry_minutes', 30)),
            ]);

            if ($quote->couponCode) {
                $coupon = Coupon::query()->where('code', $quote->couponCode)->first();

                if ($coupon) {
                    $checkout->coupon_id = $coupon->getKey();
                    $checkout->save();

                    CouponRedemption::create([
                        'coupon_id' => $coupon->getKey(),
                        'user_id' => $buyer->getKey(),
                        'checkout_id' => $checkout->getKey(),
                        'discount_amount' => $quote->discount,
                        'redeemed_at' => now(),
                    ]);

                    $coupon->increment('usage_count');
                }
            }

            foreach ($quote->sellers as $sellerId => $bucket) {
                $this->createOrder($checkout, $buyer, (int) $sellerId, $bucket, $address);
            }

            $this->reserveStock($quote);
            $this->cart->clear($buyer);

            return $checkout;
        });

        $payment = $this->createPaymentIntent($checkout, $buyer, $quote);

        return [
            'checkout' => $checkout->refresh(),
            'quote' => $quote,
            'payment' => $payment,
        ];
    }

    /**
     * Capture the payment of a checkout and hand the money to the sellers.
     *
     * @param  array<string, mixed>  $payload
     */
    public function pay(User $buyer, Checkout $checkout, array $payload = []): Checkout
    {
        if ((int) $checkout->buyer_id !== (int) $buyer->getKey()) {
            throw MarketplaceException::make('This checkout belongs to another buyer.', [], 403);
        }

        if ($checkout->status === 'paid') {
            return $checkout;
        }

        if ($checkout->status !== 'pending') {
            throw MarketplaceException::make('This checkout can no longer be paid.', ['status' => $checkout->status]);
        }

        if ($checkout->expires_at && now()->gt($checkout->expires_at)) {
            $this->cancel($buyer, $checkout, 'The checkout expired.');

            throw MarketplaceException::make('This checkout has expired.');
        }

        $transaction = PaymentTransaction::query()
            ->where('checkout_id', $checkout->getKey())
            ->latest('id')
            ->first();

        $gatewayOrderId = (string) ($transaction?->gateway_order_id ?? '');
        $gatewayName = (string) ($transaction?->gateway ?: PaymentConfig::driver());
        $method = (string) ($payload['method'] ?? $checkout->payment_method ?? 'online');

        if ($method === 'cod' || $gatewayName === 'cod') {
            $result = new PaymentResult(
                status: 'captured',
                gateway: 'cod',
                amount: (float) $checkout->total_amount,
                currency: PaymentConfig::currency(),
                gatewayOrderId: $gatewayOrderId ?: 'cod_'.$checkout->reference,
                gatewayPaymentId: 'cod_'.Str::random(12),
                method: 'cod',
                payload: ['payment_mode' => 'cash_on_delivery'],
            );
        } else {
            try {
                $result = $this->payments->driver($gatewayName)->capture(
                    $gatewayOrderId,
                    (float) $checkout->total_amount,
                    $payload + [
                        'amount' => (float) $checkout->total_amount,
                        'currency' => PaymentConfig::currency(),
                        'gateway_order_id' => $gatewayOrderId,
                    ],
                );
            } catch (PaymentException $e) {
                $this->markPaymentFailed($checkout, $transaction, $e->getMessage());

                throw MarketplaceException::make('The payment could not be completed.', ['reason' => $e->getMessage()]);
            }
        }

        if (! $result->isSuccessful()) {
            $this->markPaymentFailed($checkout, $transaction, $result->errorMessage ?? 'The payment was declined.');

            throw MarketplaceException::make($result->errorMessage ?? 'The payment was declined.');
        }

        DB::transaction(function () use ($checkout, $transaction, $result, $buyer) {
            if ($transaction) {
                $transaction->update([
                    'status' => 'captured',
                    'gateway_payment_id' => $result->gatewayPaymentId,
                    'gateway_signature' => $result->signature,
                    'method' => $result->method ?? $transaction->method,
                    'payload' => $result->payload,
                    'captured_at' => now(),
                ]);
            }

            $checkout->update([
                'status' => 'paid',
                'payment_method' => $result->method ?? $checkout->payment_method,
                'payment_reference' => $result->gatewayPaymentId ?? $checkout->payment_reference,
                'paid_at' => now(),
            ]);

            foreach ($checkout->orders as $order) {
                $order->update([
                    'payment_status' => Order::PAYMENT_PAID,
                    'payment_reference' => $result->gatewayPaymentId,
                    'gateway' => $result->gateway,
                    'payment_payload' => $result->payload,
                    'settlement_status' => Order::SETTLEMENT_PENDING,
                ]);

                $this->creditSeller($order);

                OrderEvent::create([
                    'order_id' => $order->getKey(),
                    'actor_id' => $buyer->getKey(),
                    'type' => 'payment_captured',
                    'description' => 'Payment received.',
                    'meta' => ['amount' => (float) $checkout->total_amount, 'gateway' => $result->gateway],
                ]);
            }
        });

        $this->notifyBuyerAndSellers($checkout->refresh());

        return $checkout->refresh();
    }

    /**
     * Cancel a checkout and release the reserved stock.
     */
    public function cancel(User $buyer, ?Checkout $checkout, ?string $reason = null): Checkout
    {
        if (! $checkout) {
            throw MarketplaceException::make('This checkout does not exist.', [], 404);
        }

        if ($buyer && (int) $checkout->buyer_id !== (int) $buyer->getKey()) {
            throw MarketplaceException::make('This checkout belongs to another buyer.', [], 403);
        }

        if (in_array($checkout->status, ['cancelled', 'expired'], true)) {
            return $checkout;
        }

        DB::transaction(function () use ($checkout, $reason) {
            $checkout->update(['status' => 'cancelled']);

            foreach ($checkout->orders as $order) {
                $this->releaseStock($order);

                $order->update([
                    'status' => Order::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                    'cancelled_by' => 'system',
                    'cancel_reason' => $reason,
                    'settlement_status' => Order::SETTLEMENT_NOT_ELIGIBLE,
                ]);

                OrderEvent::create([
                    'order_id' => $order->getKey(),
                    'type' => 'checkout_cancelled',
                    'description' => $reason ?: 'The checkout was cancelled.',
                ]);
            }
        });

        return $checkout->refresh();
    }

    /**
     * Create the order of a single seller.
     *
     * @param  array<string, mixed>  $bucket
     * @param  array<string, mixed>  $address
     */
    private function createOrder(Checkout $checkout, User $buyer, int $sellerId, array $bucket, array $address): Order
    {
        $order = Order::create([
            'user_id' => $buyer->getKey(),
            'order_number' => (string) Str::uuid(),
            'checkout_id' => $checkout->getKey(),
            'seller_id' => $sellerId,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_PENDING,
            'payment_method' => $checkout->payment_method,
            'total_amount' => $bucket['fee_base'],
            'subtotal' => $bucket['subtotal'],
            'discount_amount' => $bucket['discount'],
            'shipping_amount' => $bucket['shipping'],
            'buyer_fee_amount' => 0,
            'seller_fee_amount' => $bucket['seller_fee'],
            'tax_amount' => $bucket['tax'],
            'seller_payout_amount' => $bucket['payout'],
            'shipping_address' => $address['line1'] ?? null,
            'address_snapshot' => $address,
            'settlement_status' => Order::SETTLEMENT_NOT_ELIGIBLE,
        ]);

        foreach ($bucket['items'] as $item) {
            $order->items()->create([
                'product_id' => $item['product_id'],
                'product_variation_id' => $item['product_variation_id'],
                'vendor_id' => $sellerId,
                'quantity' => $item['quantity'],
                'price' => $item['unit_price'],
                'unit_price' => $item['unit_price'],
                'line_total' => $item['line_total'],
                'discount_amount' => 0,
                'buyer_fee_amount' => 0,
                'seller_fee_amount' => 0,
                'tax_amount' => 0,
                'seller_payout_amount' => $item['line_total'],
                'product_name' => $item['name'],
                'variation_name' => $item['variation'],
                'image' => $item['image'],
            ]);
        }

        OrderEvent::create([
            'order_id' => $order->getKey(),
            'actor_id' => $buyer->getKey(),
            'type' => 'order_created',
            'description' => 'Order placed.',
            'meta' => ['checkout_reference' => $checkout->reference],
        ]);

        return $order;
    }

    /**
     * Take the ordered units out of the stock of the products.
     *
     * @param  PriceQuote  $quote
     */
    private function reserveStock(PriceQuote $quote): void
    {
        if (! config('marketplace.checkout.reserve_stock_on_checkout', true)) {
            return;
        }

        foreach ($quote->items as $item) {
            $quantity = (int) $item['quantity'];

            Product::query()
                ->whereKey($item['product_id'])
                ->update(['stock' => DB::raw('GREATEST(stock - '.$quantity.', 0)')]);

            if (! empty($item['product_variation_id'])) {
                DB::table('product_variations')
                    ->where('id', $item['product_variation_id'])
                    ->update(['stock' => DB::raw('GREATEST(stock - '.$quantity.', 0)')]);
            }
        }
    }

    /**
     * Put the stock of a cancelled order back.
     */
    private function releaseStock(Order $order): void
    {
        if (! config('marketplace.checkout.reserve_stock_on_checkout', true)) {
            return;
        }

        foreach ($order->items as $item) {
            $quantity = (int) $item->quantity;

            Product::query()
                ->whereKey($item->product_id)
                ->increment('stock', $quantity);

            if ($item->product_variation_id) {
                DB::table('product_variations')
                    ->where('id', $item->product_variation_id)
                    ->increment('stock', $quantity);
            }
        }
    }

    /**
     * Credit the wallet of the seller with the pending earnings of an order.
     */
    private function creditSeller(Order $order): void
    {
        $seller = $order->seller;

        if (! $seller) {
            return;
        }

        $gross = (float) $order->subtotal - (float) $order->discount_amount + (float) $order->shipping_amount;
        $fee = (float) $order->seller_fee_amount;
        $tax = (float) $order->tax_amount;

        if ($gross > 0) {
            $this->wallet->credit(
                $seller,
                $gross,
                'sale_credit',
                WalletService::BUCKET_PENDING,
                'order',
                $order->getKey(),
                'Earnings for order '.$order->order_number,
                ['order_number' => $order->order_number],
            );
        }

        if ($fee + $tax > 0) {
            $this->wallet->debit(
                $seller,
                $fee + $tax,
                'seller_fee',
                WalletService::BUCKET_PENDING,
                'order',
                $order->getKey(),
                'Platform fee for order '.$order->order_number,
                ['order_number' => $order->order_number, 'fee' => $fee, 'tax' => $tax],
            );
        }
    }

    /**
     * Ask the gateway for a payment order.
     */
    private function createPaymentIntent(Checkout $checkout, User $buyer, PriceQuote $quote): PaymentResult
    {
        $isCod = ($checkout->payment_method === 'cod');
        $gatewayName = $isCod ? 'cod' : PaymentConfig::driver();

        $transaction = PaymentTransaction::create([
            'checkout_id' => $checkout->getKey(),
            'user_id' => $buyer->getKey(),
            'gateway' => $gatewayName,
            'method' => $checkout->payment_method ?: 'online',
            'amount' => $quote->total,
            'currency' => $quote->currency,
            'status' => 'created',
        ]);

        if ($isCod) {
            $result = new PaymentResult(
                status: 'created',
                gateway: 'cod',
                amount: (float) $quote->total,
                currency: $quote->currency,
                gatewayOrderId: 'cod_'.$checkout->reference,
                method: 'cod',
                payload: ['reference' => $checkout->reference, 'cod' => true],
            );

            $transaction->update([
                'gateway_order_id' => $result->gatewayOrderId,
                'payload' => $result->payload,
                'method' => 'cod',
            ]);

            return $result;
        }

        try {
            $result = $this->payments->driver($gatewayName)->createOrder(
                (float) $quote->total,
                $quote->currency,
                $checkout->reference,
                [
                    'type' => 'marketplace_checkout',
                    'checkout_id' => $checkout->getKey(),
                    'buyer_id' => $buyer->getKey(),
                    'method' => $checkout->payment_method,
                ],
            );
        } catch (PaymentException $e) {
            $transaction->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            $this->cancel($buyer, $checkout, 'The payment gateway rejected the request.');

            throw MarketplaceException::make('The payment could not be started.', ['reason' => $e->getMessage()]);
        }

        $transaction->update([
            'gateway_order_id' => $result->gatewayOrderId,
            'payload' => $result->payload,
            'method' => $result->method ?? $transaction->method,
        ]);

        return $result;
    }

    /**
     * Mark the payment of a checkout as failed.
     */
    private function markPaymentFailed(Checkout $checkout, ?PaymentTransaction $transaction, string $reason): void
    {
        if ($transaction) {
            $transaction->update([
                'status' => 'failed',
                'error_message' => $reason,
            ]);
        }

        $checkout->update(['status' => 'failed']);
    }

    /**
     * Resolve the delivery address of the checkout.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function resolveAddress(User $buyer, array $data): array
    {
        if (! empty($data['address_id'])) {
            $address = Address::query()
                ->forUser($buyer->getKey())
                ->whereKey($data['address_id'])
                ->first();

            if (! $address) {
                throw MarketplaceException::make('This address does not exist.', ['address_id' => $data['address_id']], 404);
            }

            return $this->snapshot($address->toArray());
        }

        if (! empty($data['address']) && is_array($data['address'])) {
            return $this->snapshot($data['address']);
        }

        $default = Address::query()->forUser($buyer->getKey())->where('is_default', true)->first()
            ?? Address::query()->forUser($buyer->getKey())->latest('id')->first();

        if (! $default) {
            throw MarketplaceException::make('A delivery address is required.');
        }

        return $this->snapshot($default->toArray());
    }

    /**
     * @param  array<string, mixed>  $address
     * @return array<string, mixed>
     */
    private function snapshot(array $address): array
    {
        return array_filter([
            'recipient_name' => $address['recipient_name'] ?? null,
            'phone' => $address['phone'] ?? null,
            'line1' => $address['line1'] ?? null,
            'line2' => $address['line2'] ?? null,
            'area' => $address['area'] ?? null,
            'city' => $address['city'] ?? null,
            'state' => $address['state'] ?? null,
            'pincode' => $address['pincode'] ?? null,
            'country' => $address['country'] ?? 'India',
            'landmark' => $address['landmark'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Tell the buyer and the sellers that the payment went through.
     */
    private function notifyBuyerAndSellers(Checkout $checkout): void
    {
        $buyer = $checkout->buyer;

        if ($buyer) {
            $this->notifications->orderUpdated(
                $buyer,
                'Payment received',
                'Your payment for order '.$checkout->reference.' was received. The sellers have been notified.',
                ['checkout_id' => $checkout->getKey(), 'reference' => $checkout->reference],
            );
        }

        foreach ($checkout->orders as $order) {
            $seller = $order->seller;

            if (! $seller) {
                continue;
            }

            $this->notifications->saleUpdated(
                $seller,
                'New order received',
                'You have a new order of '.$order->total_amount.' '.(string) config('marketplace.currency', 'INR').'. Accept it to start processing.',
                ['order_id' => $order->getKey(), 'order_number' => $order->order_number],
            );
        }
    }
}
