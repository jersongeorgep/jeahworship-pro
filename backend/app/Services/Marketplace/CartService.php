<?php

namespace App\Services\Marketplace;

use App\Exceptions\MarketplaceException;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Services\Marketplace\Data\PriceQuote;
use Illuminate\Support\Collection;

/**
 * The shopping cart of a buyer.
 */
class CartService
{
    public function __construct(private readonly PricingService $pricing) {}

    /**
     * @return Collection<int, CartItem>
     */
    public function items(User $buyer): Collection
    {
        return CartItem::query()
            ->forUser($buyer->getKey())
            ->with(['product', 'variation'])
            ->orderBy('id')
            ->get();
    }

    /**
     * Put a product (or one of its variations) in the cart.
     */
    public function add(User $buyer, int $productId, int $quantity = 1, ?int $variationId = null): CartItem
    {
        $quantity = max(1, $quantity);
        $maxQuantity = (int) config('marketplace.checkout.max_quantity_per_item', 20);

        $product = Product::query()->with('variations')->find($productId);

        if (! $product) {
            throw MarketplaceException::make('This product does not exist.', ['product_id' => $productId], 404);
        }

        if (! $product->isVisible()) {
            throw MarketplaceException::make('This product is not available.', ['product_id' => $productId]);
        }

        if ((int) $product->vendor_id === (int) $buyer->getKey()) {
            throw MarketplaceException::make('You cannot buy your own product.', ['product_id' => $productId]);
        }

        $variation = null;

        if ($variationId) {
            $variation = $product->variations->firstWhere('id', $variationId);

            if (! $variation || ! $variation->is_active) {
                throw MarketplaceException::make('This product option is not available.', [
                    'product_id' => $productId,
                    'product_variation_id' => $variationId,
                ]);
            }
        }

        $existing = CartItem::query()
            ->forUser($buyer->getKey())
            ->where('product_id', $product->getKey())
            ->where('product_variation_id', $variation?->getKey())
            ->first();

        $quantity += (int) ($existing?->quantity ?? 0);

        if ($quantity > $maxQuantity) {
            throw MarketplaceException::make("You may order at most {$maxQuantity} units of this product.", [
                'max_quantity' => $maxQuantity,
            ]);
        }

        $stock = $variation ? (int) $variation->stock : (int) $product->stock;

        if ($stock < $quantity) {
            throw MarketplaceException::make("Only {$stock} unit(s) are left.", [
                'product_id' => $product->getKey(),
                'available' => $stock,
            ]);
        }

        $unitPrice = $variation && $variation->price !== null
            ? (float) $variation->price
            : (float) $product->price;

        if ($existing) {
            $existing->update([
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
            ]);

            return $existing->refresh();
        }

        return CartItem::create([
            'user_id' => $buyer->getKey(),
            'product_id' => $product->getKey(),
            'product_variation_id' => $variation?->getKey(),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
        ]);
    }

    /**
     * Change the quantity of a cart line.
     */
    public function update(User $buyer, int $cartItemId, int $quantity): CartItem
    {
        $item = $this->findForUser($buyer, $cartItemId);

        if ($quantity <= 0) {
            $item->delete();

            throw MarketplaceException::make('The item was removed from your cart.', ['removed' => true]);
        }

        $maxQuantity = (int) config('marketplace.checkout.max_quantity_per_item', 20);

        if ($quantity > $maxQuantity) {
            throw MarketplaceException::make("You may order at most {$maxQuantity} units of this product.", [
                'max_quantity' => $maxQuantity,
            ]);
        }

        $stock = $item->variation
            ? (int) $item->variation->stock
            : (int) ($item->product?->stock ?? 0);

        if ($stock < $quantity) {
            throw MarketplaceException::make("Only {$stock} unit(s) are left.", [
                'product_id' => $item->product_id,
                'available' => $stock,
            ]);
        }

        $item->update(['quantity' => $quantity]);

        return $item->refresh();
    }

    public function remove(User $buyer, int $cartItemId): void
    {
        $this->findForUser($buyer, $cartItemId)->delete();
    }

    public function clear(User $buyer): void
    {
        CartItem::query()->forUser($buyer->getKey())->delete();
    }

    /**
     * The cart with its price breakdown.
     *
     * @return array<string, mixed>
     */
    public function summary(User $buyer, ?string $couponCode = null): array
    {
        $items = $this->items($buyer);

        if ($items->isEmpty()) {
            $empty = new PriceQuote;
            $empty->currency = (string) config('marketplace.currency', 'INR');

            return [
                'items' => [],
                'totals' => $empty->toArray(),
            ];
        }

        $quote = $this->pricing->quote($items, $couponCode, $buyer);

        return [
            'items' => collect($quote->items)->map(fn (array $item) => [
                'cart_item_id' => $item['cart_item_id'],
                'product_id' => $item['product_id'],
                'product_variation_id' => $item['product_variation_id'],
                'name' => $item['name'],
                'variation' => $item['variation'],
                'image' => $item['image'],
                'seller_id' => $item['seller_id'],
                'unit_price' => $item['unit_price'],
                'quantity' => $item['quantity'],
                'line_total' => $item['line_total'],
                'available_stock' => $item['available_stock'],
            ])->all(),
            'totals' => $quote->toArray(),
        ];
    }

    /**
     * Find a cart line that belongs to the buyer.
     */
    private function findForUser(User $buyer, int $cartItemId): CartItem
    {
        $item = CartItem::query()
            ->forUser($buyer->getKey())
            ->with(['product', 'variation'])
            ->find($cartItemId);

        if (! $item) {
            throw MarketplaceException::make('This cart item does not exist.', ['cart_item_id' => $cartItemId], 404);
        }

        return $item;
    }
}
