<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\PayoutAccount;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\WalletAccount;
use App\Services\Marketplace\CartService;
use App\Services\Marketplace\CheckoutService;
use App\Services\Marketplace\OrderService;
use App\Services\Marketplace\SellerService;
use App\Services\Marketplace\SettlementService;
use App\Services\Marketplace\WalletService;
use App\Services\Marketplace\WithdrawalService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The whole marketplace life cycle: a buyer pays, the seller fulfils, the
 * earnings settle and the seller withdraws them.
 */
class MarketplaceFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        config([
            'marketplace.buyer_fee' => ['type' => 'percentage', 'value' => 2.0, 'min' => 0, 'max' => 0, 'tax_percent' => 0],
            'marketplace.seller_fee' => ['type' => 'percentage', 'value' => 5.0, 'min' => 0, 'max' => 0, 'tax_percent' => 0],
            'marketplace.use_fee_rules_table' => false,
            'marketplace.checkout.default_shipping_fee' => 40,
            'marketplace.checkout.free_shipping_threshold' => 0,
            'marketplace.checkout.reserve_stock_on_checkout' => true,
            'marketplace.withdrawal.min_amount' => 100,
            'marketplace.withdrawal.require_verified_payout_account' => true,
            'marketplace.settlement.release_delay_days' => 3,
            'marketplace.payment.driver' => 'fake',
        ]);
    }

    public function test_a_buyer_purchases_a_listing_and_the_seller_is_paid_out(): void
    {
        $seller = $this->seller();
        $buyer = $this->buyer();
        $product = $this->product($seller, ['price' => 1000, 'stock' => 10]);

        $address = Address::create([
            'user_id' => $buyer->getKey(),
            'recipient_name' => 'Buyer',
            'phone' => '9999999999',
            'line1' => '12 Church Street',
            'city' => 'Kochi',
            'state' => 'Kerala',
            'pincode' => '682001',
            'country' => 'India',
            'is_default' => true,
        ]);

        // The buyer fills the cart.
        $cart = app(CartService::class);
        $cart->add($buyer, $product->getKey(), 2);

        $summary = $cart->summary($buyer);

        $this->assertCount(1, $summary['items']);
        $this->assertSame(2000.0, $summary['totals']['subtotal']);
        $this->assertSame(40.0, $summary['totals']['shipping']);
        $this->assertSame(40.8, $summary['totals']['buyer_fee']);

        // The checkout turns the cart into one order for the seller.
        $checkoutService = app(CheckoutService::class);
        $result = $checkoutService->create($buyer, [
            'address_id' => $address->getKey(),
            'payment_method' => 'upi',
        ]);

        $checkout = $result['checkout'];

        $this->assertSame('pending', $checkout->status);
        $this->assertSame('upi', $checkout->payment_method);
        $this->assertSame(2080.8, (float) $checkout->total_amount);
        $this->assertCount(1, $checkout->orders);
        $this->assertCount(0, $cart->items($buyer));

        // The stock is reserved.
        $this->assertSame(8, (int) $product->refresh()->stock);

        // The buyer pays.
        $checkoutService->pay($buyer, $checkout->refresh());

        $order = $checkout->refresh()->orders->first();

        $this->assertSame('paid', $checkout->status);
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(2040.0, (float) $order->total_amount);
        $this->assertSame(1938.0, (float) $order->seller_payout_amount);

        // The seller has the earnings in the pending bucket.
        $wallet = app(WalletService::class)->account($seller);

        $this->assertSame(1938.0, (float) $wallet->balance_pending);
        $this->assertSame(0.0, (float) $wallet->balance_available);
        $this->assertSame(2040.0, (float) $wallet->total_earned);
        $this->assertSame(102.0, (float) $wallet->total_fees);

        // The seller fulfils the order.
        $orders = app(OrderService::class);
        $orders->accept($order, $seller);
        $orders->markProcessing($order, $seller);
        $orders->ship($order, $seller, ['carrier' => 'Delhivery', 'tracking_number' => 'TRK1']);
        $orders->deliver($order, $seller);

        $this->assertSame(Order::STATUS_DELIVERED, $order->refresh()->status);
        $this->assertSame(Order::SETTLEMENT_PENDING, $order->settlement_status);
        $this->assertNotNull($order->settlement_due_at);

        // The settlement moves the money to the available bucket.
        $released = app(SettlementService::class)->release($order->refresh());

        $this->assertTrue($released);
        $this->assertSame(Order::SETTLEMENT_SETTLED, $order->refresh()->settlement_status);
        $this->assertSame(0.0, (float) $wallet->refresh()->balance_pending);
        $this->assertSame(1938.0, (float) $wallet->balance_available);

        // The seller withdraws the money.
        $payoutAccount = PayoutAccount::create([
            'user_id' => $seller->getKey(),
            'type' => 'upi',
            'account_holder_name' => 'Seller',
            'upi_id' => 'seller@upi',
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'status' => 'verified',
        ]);

        $withdrawalService = app(WithdrawalService::class);
        $withdrawal = $withdrawalService->request($seller, 1000, 'upi', $payoutAccount->getKey());

        $this->assertSame('pending', $withdrawal->status);
        $this->assertSame(938.0, (float) $wallet->refresh()->balance_available);

        $admin = $this->admin();
        $withdrawalService->approve($withdrawal, $admin);
        $withdrawalService->complete($withdrawal->refresh(), 'PAYOUT-1');

        $this->assertSame('completed', $withdrawal->refresh()->status);
        $this->assertSame(938.0, (float) $wallet->refresh()->balance_available);
        $this->assertSame(1000.0, (float) $wallet->balance_withdrawn);

        // Every movement is in the ledger.
        $this->assertSame(6, $wallet->transactions()->count());
    }

    public function test_a_cart_with_two_sellers_fans_out_into_two_orders(): void
    {
        $sellerA = $this->seller();
        $sellerB = $this->seller();
        $buyer = $this->buyer();

        $productA = $this->product($sellerA, ['price' => 500, 'stock' => 5]);
        $productB = $this->product($sellerB, ['price' => 300, 'stock' => 5]);

        $cart = app(CartService::class);
        $cart->add($buyer, $productA->getKey(), 1);
        $cart->add($buyer, $productB->getKey(), 1);

        $result = app(CheckoutService::class)->create($buyer, [
            'address' => [
                'recipient_name' => 'Buyer',
                'phone' => '9999999999',
                'line1' => '12 Church Street',
                'city' => 'Kochi',
                'state' => 'Kerala',
                'pincode' => '682001',
            ],
        ]);

        $checkout = $result['checkout'];

        $this->assertCount(2, $checkout->orders);
        $this->assertSame(540.0, (float) $checkout->orders->firstWhere('seller_id', $sellerA->getKey())->total_amount);
        $this->assertSame(340.0, (float) $checkout->orders->firstWhere('seller_id', $sellerB->getKey())->total_amount);

        // 800 subtotal + 2 x 40 shipping + 2% buyer fee on 880
        $this->assertSame(800.0, (float) $checkout->subtotal);
        $this->assertSame(80.0, (float) $checkout->shipping_amount);
        $this->assertSame(17.6, (float) $checkout->buyer_fee_amount);
        $this->assertSame(897.6, (float) $checkout->total_amount);
    }

    public function test_a_buyer_cannot_buy_a_listing_that_is_not_approved(): void
    {
        $seller = $this->seller();
        $buyer = $this->buyer();

        $product = $this->product($seller, ['status' => Product::STATUS_PENDING]);

        $this->expectException(\App\Exceptions\MarketplaceException::class);

        app(CartService::class)->add($buyer, $product->getKey(), 1);
    }

    public function test_a_seller_needs_an_approved_profile_to_publish(): void
    {
        $seller = $this->seller(['status' => 'pending']);

        $this->expectException(\App\Exceptions\MarketplaceException::class);

        app(\App\Services\Marketplace\ProductService::class)->store($seller, [
            'name' => 'A new listing',
            'price' => 100,
            'stock' => 5,
        ]);
    }

    public function test_the_buyer_can_review_a_delivered_product(): void
    {
        $seller = $this->seller();
        $buyer = $this->buyer();
        $product = $this->product($seller);

        $address = Address::create([
            'user_id' => $buyer->getKey(),
            'recipient_name' => 'Buyer',
            'phone' => '9999999999',
            'line1' => '12 Church Street',
            'city' => 'Kochi',
            'state' => 'Kerala',
            'pincode' => '682001',
            'is_default' => true,
        ]);

        $cart = app(CartService::class);
        $cart->add($buyer, $product->getKey(), 1);

        $checkout = app(CheckoutService::class)->create($buyer, ['address_id' => $address->getKey()]);
        app(CheckoutService::class)->pay($buyer, $checkout['checkout']->refresh());

        $order = $checkout['checkout']->refresh()->orders->first();

        $orders = app(OrderService::class);
        $orders->accept($order, $seller);
        $orders->ship($order, $seller);
        $orders->deliver($order, $seller);

        $review = \App\Models\ProductReview::create([
            'product_id' => $product->getKey(),
            'order_id' => $order->getKey(),
            'user_id' => $buyer->getKey(),
            'rating' => 5,
            'body' => 'Excellent quality.',
            'status' => 'pending',
        ]);

        $this->assertSame(5, (int) $review->rating);
        $this->assertSame('pending', $review->status);
    }

    private function buyer(): User
    {
        return User::create([
            'name' => 'Marketplace Buyer',
            'email' => 'buyer-'.uniqid().'@example.test',
            'password' => 'Secret@123',
            'is_active' => true,
            'member_status' => User::STATUS_ACTIVE,
        ]);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Marketplace Admin',
            'email' => 'admin-'.uniqid().'@example.test',
            'password' => 'Secret@123',
            'is_active' => true,
            'member_status' => User::STATUS_ACTIVE,
        ]);
    }

    private function seller(array $attributes = []): User
    {
        $seller = User::create([
            'name' => 'Marketplace Seller',
            'email' => 'seller-'.uniqid().'@example.test',
            'password' => 'Secret@123',
            'is_active' => true,
            'is_vendor' => true,
            'vendor_status' => 'approved',
            'member_status' => User::STATUS_ACTIVE,
        ]);

        SellerProfile::create(array_merge([
            'user_id' => $seller->getKey(),
            'display_name' => 'Marketplace Seller',
            'phone' => '9999999999',
            'status' => 'approved',
            'approved_at' => now(),
        ], $attributes));

        return $seller;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function product(User $seller, array $attributes = []): Product
    {
        return Product::create(array_merge([
            'vendor_id' => $seller->getKey(),
            'name' => 'Marketplace listing '.uniqid(),
            'description' => 'A listing in the marketplace.',
            'price' => 500,
            'stock' => 10,
            'status' => Product::STATUS_APPROVED,
            'slug' => 'listing-'.uniqid(),
            'is_active' => true,
            'is_published' => true,
            'approved_at' => now(),
        ], $attributes));
    }
}
