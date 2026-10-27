<?php

namespace App\Services\Marketplace;

use App\Exceptions\MarketplaceException;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\User;
use App\Services\Marketplace\Data\PriceQuote;

/**
 * Turns a set of cart lines into a full price breakdown.
 *
 * The buyer pays the product price plus the buyer platform fee, shipping and
 * any coupon discount. Each seller receives their own share minus the seller
 * platform fee.
 */
class PricingService
{
    public function __construct(private readonly FeeCalculator $fees) {}

    /**
     * Quote a set of cart lines.
     *
     * @param  iterable<CartItem>  $cartItems
     */
    public function quote(iterable $cartItems, ?string $couponCode = null, ?User $buyer = null): PriceQuote
    {
        $quote = new PriceQuote();
        $quote->currency = (string) config('marketplace.currency', 'INR');

        $lines = $this->normalise($cartItems);

        if ($lines === []) {
            throw MarketplaceException::make('Your cart is empty.', ['cart' => 'empty']);
        }

        $quote->items = $lines;

        $sellerBuckets = [];
        $subtotal = 0.0;

        foreach ($lines as $line) {
            $sellerId = $line['seller_id'];
            $sellerBuckets[$sellerId] ??= [
                'seller_id' => $sellerId,
                'subtotal' => 0.0,
                'discount' => 0.0,
                'shipping' => 0.0,
                'seller_fee' => 0.0,
                'tax' => 0.0,
                'payout' => 0.0,
                'fee_base' => 0.0,
                'items' => [],
            ];

            $sellerBuckets[$sellerId]['subtotal'] += $line['line_total'];
            $sellerBuckets[$sellerId]['items'][] = $line;
            $subtotal += $line['line_total'];
        }

        $quote->subtotal = round($subtotal, 2);

        $coupon = $this->resolveCoupon($couponCode, $quote->subtotal, $buyer);

        if ($coupon) {
            $quote->couponCode = $coupon->code;
            $quote->discount = $this->discountFor($coupon, $quote->subtotal);
            $this->allocateDiscount($sellerBuckets, $quote->discount, $coupon->applies_to_shipping);
        }

        $shipping = $this->shippingFor($sellerBuckets);
        $quote->shipping = round($shipping, 2);

        $feeBase = round($quote->subtotal - $quote->discount + $quote->shipping, 2);
        $buyerFee = $this->fees->buyer($feeBase);

        $quote->buyerFee = $buyerFee->fee;
        $quote->tax = $buyerFee->tax;
        $quote->total = round($feeBase + $buyerFee->total(), 2);

        foreach ($sellerBuckets as $sellerId => $bucket) {
            $sellerFeeBase = round($bucket['subtotal'] - $bucket['discount'] + $bucket['shipping'], 2);
            $sellerFee = $this->fees->seller(
                $sellerFeeBase,
                $sellerId,
                $this->primaryCategoryId($bucket['items']),
            );

            $bucket['fee_base'] = $sellerFeeBase;
            $bucket['seller_fee'] = $sellerFee->fee;
            $bucket['tax'] = $sellerFee->tax;
            $bucket['payout'] = round($sellerFeeBase - $sellerFee->total(), 2);

            $quote->sellers[$sellerId] = $bucket;
        }

        return $quote;
    }

    /**
     * Build the quote for the cart of a buyer.
     */
    public function quoteCart(User $buyer, ?string $couponCode = null): PriceQuote
    {
        $items = CartItem::query()
            ->forUser($buyer->getKey())
            ->with(['product', 'variation'])
            ->get();

        return $this->quote($items, $couponCode, $buyer);
    }

    /**
     * Validate the cart lines and turn them into plain price lines.
     *
     * @param  iterable<CartItem>  $cartItems
     * @return array<int, array<string, mixed>>
     */
    private function normalise(iterable $cartItems): array
    {
        $maxQuantity = (int) config('marketplace.checkout.max_quantity_per_item', 20);
        $lines = [];

        foreach ($cartItems as $item) {
            $product = $item->product;

            if (! $product) {
                continue;
            }

            if (! $product->isVisible()) {
                throw MarketplaceException::make(
                    "\"{$product->name}\" is no longer available.",
                    ['product_id' => $product->getKey()],
                );
            }

            $quantity = max(1, (int) $item->quantity);

            if ($quantity > $maxQuantity) {
                throw MarketplaceException::make(
                    "You may order at most {$maxQuantity} units of \"{$product->name}\".",
                    ['product_id' => $product->getKey(), 'max_quantity' => $maxQuantity],
                );
            }

            $variation = $item->variation;
            $stock = $variation ? (int) $variation->stock : (int) $product->stock;

            if ($stock < $quantity) {
                throw MarketplaceException::make(
                    "Only {$stock} unit(s) of \"{$product->name}\" are left.",
                    ['product_id' => $product->getKey(), 'available' => $stock],
                );
            }

            $unitPrice = $variation && $variation->price !== null
                ? (float) $variation->price
                : (float) $product->price;

            if ($item->unit_price !== null) {
                $unitPrice = (float) $item->unit_price;
            }

            $lines[] = [
                'cart_item_id' => $item->getKey(),
                'product_id' => $product->getKey(),
                'product_variation_id' => $variation?->getKey(),
                'name' => $product->name,
                'variation' => $variation ? $variation->name.': '.$variation->value : null,
                'image' => $product->image,
                'seller_id' => (int) $product->vendor_id,
                'marketplace_category_id' => $product->marketplace_category_id,
                'unit_price' => round($unitPrice, 2),
                'quantity' => $quantity,
                'line_total' => round($unitPrice * $quantity, 2),
                'available_stock' => $stock,
                'shipping_fee' => round((float) $product->shipping_fee, 2),
                'free_shipping_threshold' => $product->free_shipping_threshold !== null
                    ? (float) $product->free_shipping_threshold
                    : null,
            ];
        }

        return $lines;
    }

    /**
     * Resolve and validate the coupon for this basket.
     */
    private function resolveCoupon(?string $couponCode, float $subtotal, ?User $buyer): ?Coupon
    {
        if (! $couponCode) {
            return null;
        }

        $coupon = Coupon::query()->whereRaw('upper(code) = ?', [strtoupper($couponCode)])->first();

        if (! $coupon || ! $coupon->isRedeemable()) {
            throw MarketplaceException::make('This coupon is not valid.', ['coupon' => $couponCode]);
        }

        if ($subtotal < (float) $coupon->min_order_amount) {
            throw MarketplaceException::make(
                'This coupon needs a minimum order value of '.$coupon->min_order_amount.'.',
                ['coupon' => $couponCode, 'min_order_amount' => (float) $coupon->min_order_amount],
            );
        }

        if ($buyer) {
            $used = CouponRedemption::query()
                ->where('coupon_id', $coupon->getKey())
                ->where('user_id', $buyer->getKey())
                ->count();

            if ($used >= (int) $coupon->per_user_limit) {
                throw MarketplaceException::make(
                    'You have already used this coupon.',
                    ['coupon' => $couponCode],
                );
            }
        }

        return $coupon;
    }

    /**
     * The discount a coupon gives on the given subtotal.
     */
    private function discountFor(Coupon $coupon, float $subtotal): float
    {
        if ($coupon->type === 'fixed') {
            return round(min((float) $coupon->value, $subtotal), 2);
        }

        $maxPercent = (float) config('marketplace.coupons.max_discount_percent', 90);
        $percent = min((float) $coupon->value, $maxPercent);

        $discount = round($subtotal * $percent / 100, 2);

        if ($coupon->max_discount_amount !== null) {
            $discount = min($discount, (float) $coupon->max_discount_amount);
        }

        return round(min($discount, $subtotal), 2);
    }

    /**
     * Spread the coupon discount over the sellers, proportional to what each
     * of them is selling.
     *
     * @param  array<int, array<string, mixed>>  $sellerBuckets
     */
    private function allocateDiscount(array &$sellerBuckets, float $discount, bool $appliesToShipping): void
    {
        if ($discount <= 0) {
            return;
        }

        $total = array_sum(array_column($sellerBuckets, 'subtotal'));

        if ($total <= 0) {
            return;
        }

        $allocated = 0.0;
        $sellerIds = array_keys($sellerBuckets);
        $last = end($sellerIds);

        foreach ($sellerIds as $sellerId) {
            $share = $sellerId === $last
                ? round($discount - $allocated, 2)
                : round($discount * $sellerBuckets[$sellerId]['subtotal'] / $total, 2);

            $share = min($share, $sellerBuckets[$sellerId]['subtotal']);
            $sellerBuckets[$sellerId]['discount'] = round($sellerBuckets[$sellerId]['discount'] + $share, 2);
            $allocated = round($allocated + $share, 2);
        }
    }

    /**
     * Shipping is charged per seller. A seller whose basket reaches the free
     * shipping threshold does not pay for delivery.
     *
     * @param  array<int, array<string, mixed>>  $sellerBuckets
     */
    private function shippingFor(array &$sellerBuckets): float
    {
        $globalThreshold = (float) config('marketplace.checkout.free_shipping_threshold', 0);
        $defaultFee = (float) config('marketplace.checkout.default_shipping_fee', 0);
        $total = 0.0;

        foreach ($sellerBuckets as $sellerId => $bucket) {
            $sellerSubtotal = $bucket['subtotal'];
            $isFree = false;

            foreach ($bucket['items'] as $item) {
                $threshold = $item['free_shipping_threshold'];

                if (($threshold !== null && $sellerSubtotal >= $threshold)
                    || ($globalThreshold > 0 && $sellerSubtotal >= $globalThreshold)) {
                    $isFree = true;
                    break;
                }
            }

            if ($isFree) {
                $shipping = 0.0;
            } else {
                // One delivery charge per seller: the highest fee of their listings.
                $fees = array_map(
                    fn (array $item) => $item['shipping_fee'] > 0 ? $item['shipping_fee'] : $defaultFee,
                    $bucket['items']
                );

                $shipping = $fees === [] ? $defaultFee : max($fees);
            }

            $sellerBuckets[$sellerId]['shipping'] = round($shipping, 2);
            $total += $shipping;
        }

        return $total;
    }

    /**
     * The category used to look up a category specific seller fee.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function primaryCategoryId(array $items): ?int
    {
        foreach ($items as $item) {
            if (! empty($item['marketplace_category_id'])) {
                return (int) $item['marketplace_category_id'];
            }
        }

        return null;
    }
}
