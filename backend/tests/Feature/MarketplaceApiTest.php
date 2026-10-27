<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CustomNotification;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReport;
use App\Models\SellerProfile;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * The HTTP surface of the marketplace: the public catalogue, the buyer and
 * seller endpoints and the admin moderation endpoints.
 */
class MarketplaceApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->seed(RolesAndPermissionsSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        config([
            'marketplace.buyer_fee' => ['type' => 'percentage', 'value' => 2.0, 'min' => 0, 'max' => 0, 'tax_percent' => 0],
            'marketplace.seller_fee' => ['type' => 'percentage', 'value' => 5.0, 'min' => 0, 'max' => 0, 'tax_percent' => 0],
            'marketplace.use_fee_rules_table' => false,
            'marketplace.checkout.default_shipping_fee' => 40,
            'marketplace.checkout.free_shipping_threshold' => 0,
            'marketplace.withdrawal.min_amount' => 100,
            'marketplace.seller.require_approval' => true,
            'marketplace.products.require_approval' => true,
            'marketplace.payment.driver' => 'fake',
            'marketplace.platform.email' => 'platform-'.uniqid().'@example.test',
        ]);
    }

    public function test_the_catalogue_is_public(): void
    {
        $seller = $this->seller();
        $this->product($seller);

        $response = $this->getJson('/api/v1/marketplace/products');

        $response->assertOk();
        $response->assertJsonPath('data.0.name', 'Public listing');
    }

    public function test_a_listing_of_a_pending_seller_is_not_in_the_catalogue(): void
    {
        $seller = $this->seller();
        $this->product($seller, ['status' => Product::STATUS_PENDING]);

        $this->getJson('/api/v1/marketplace/products')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_the_buyer_can_fill_the_cart_and_checkout(): void
    {
        $seller = $this->seller();
        $buyer = $this->buyer();
        $product = $this->product($seller);

        Sanctum::actingAs($buyer);

        $this->postJson('/api/v1/marketplace/cart', [
            'product_id' => $product->getKey(),
            'quantity' => 2,
        ])->assertOk();

        $cart = $this->getJson('/api/v1/marketplace/cart')->assertOk();
        $this->assertEquals(1000.0, $cart->json('totals.subtotal'));
        $this->assertEquals(40.0, $cart->json('totals.shipping'));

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

        $response = $this->postJson('/api/v1/marketplace/checkouts', [
            'address_id' => $address->getKey(),
            'payment_method' => 'upi',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('checkout.status', 'pending');
        $response->assertJsonPath('checkout.payment_method', 'upi');

        $checkoutId = $response->json('checkout.id');

        $this->postJson("/api/v1/marketplace/checkouts/{$checkoutId}/pay")
            ->assertOk()
            ->assertJsonPath('checkout.status', 'paid');

        $this->getJson('/api/v1/marketplace/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_the_buyer_cannot_see_the_cart_of_somebody_else(): void
    {
        $buyer = $this->buyer();
        $other = $this->buyer();

        Sanctum::actingAs($other);

        $this->getJson('/api/v1/marketplace/addresses')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/marketplace/cart')->assertOk();
    }

    public function test_the_seller_can_publish_a_listing_that_waits_for_review(): void
    {
        $seller = $this->seller();

        Sanctum::actingAs($seller);

        $this->postJson('/api/v1/marketplace/seller/products', [
            'name' => 'A listing that waits for review',
            'price' => 750,
            'stock' => 4,
        ])->assertCreated()->assertJsonPath('product.status', 'pending');

        $this->getJson('/api/v1/marketplace/seller/products')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_the_admin_can_approve_a_listing(): void
    {
        $admin = $this->admin();
        $seller = $this->seller();
        $product = $this->product($seller, ['status' => Product::STATUS_PENDING]);

        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/v1/marketplace/products/{$product->getKey()}/approve")
            ->assertOk()
            ->assertJsonPath('product.status', 'approved');
    }

    public function test_the_admin_can_approve_a_seller(): void
    {
        $admin = $this->admin();
        $seller = $this->seller(['status' => 'pending']);

        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/v1/marketplace/sellers/{$seller->sellerProfile->getKey()}/approve")
            ->assertOk()
            ->assertJsonPath('seller.status', 'approved');
    }

    public function test_approving_a_listing_publishes_it_in_the_catalogue(): void
    {
        $admin = $this->admin();
        $seller = $this->seller();
        $product = $this->product($seller, [
            'status' => Product::STATUS_PENDING,
            'is_published' => false,
            'approved_at' => null,
        ]);

        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/v1/marketplace/products/{$product->getKey()}/approve")
            ->assertOk()
            ->assertJsonPath('product.is_published', true);

        $this->getJson('/api/v1/marketplace/products')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Public listing');
    }

    public function test_the_platform_store_can_create_its_own_listing(): void
    {
        $admin = $this->admin();

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/admin/v1/marketplace/products', [
            'name' => 'Jeah Worship Hymnal',
            'description' => 'The official hymn book of Jeah Worship.',
            'price' => 350,
            'stock' => 25,
            'sku' => 'JW-HYMNAL',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('product.status', Product::STATUS_APPROVED);
        $response->assertJsonPath('product.is_published', true);
        $response->assertJsonPath('product.seller.is_official', true);
        $response->assertJsonPath('product.seller.name', config('marketplace.platform.name'));

        $this->getJson('/api/v1/marketplace/products')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Jeah Worship Hymnal')
            ->assertJsonPath('data.0.is_official', true);
    }

    public function test_a_regular_member_may_not_use_the_admin_marketplace_api(): void
    {
        $buyer = $this->buyer();

        Sanctum::actingAs($buyer);

        $this->getJson('/api/admin/v1/marketplace/products')->assertForbidden();
    }

    public function test_the_buyer_cancels_a_pending_order(): void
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

        Sanctum::actingAs($buyer);

        $this->postJson('/api/v1/marketplace/cart', ['product_id' => $product->getKey()])->assertOk();

        $checkoutId = $this->postJson('/api/v1/marketplace/checkouts', [
            'address_id' => $address->getKey(),
        ])->json('checkout.id');

        $this->postJson("/api/v1/marketplace/checkouts/{$checkoutId}/pay")->assertOk();

        $orderId = Order::query()->latest('id')->value('id');

        $this->postJson("/api/v1/marketplace/orders/{$orderId}/cancel", [
            'reason' => 'Ordered by mistake.',
        ])->assertOk()->assertJsonPath('order.status', Order::STATUS_CANCELLED);
    }

    public function test_the_dashboard_surfaces_notifications_and_product_reports(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $seller = $this->seller();
        $product = $this->product($seller, ['name' => 'Flagged hymnal']);

        ProductReport::create([
            'product_id' => $product->getKey(),
            'reported_by' => $buyer->getKey(),
            'reason' => 'misleading',
            'status' => 'open',
        ]);

        CustomNotification::create([
            'title' => 'Youth convention',
            'type' => 'convention',
            'content_type' => 'text',
            'message' => 'Join us this weekend.',
            'template_type' => 'other_template',
            'target_audience' => 'all',
            'status' => 'sent',
            'sent_at' => now(),
            'created_by' => $admin->getKey(),
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('reports.totals.open', 1)
            ->assertJsonPath('reports.recent.0.product_name', 'Flagged hymnal')
            ->assertJsonPath('notifications.totals.sent', 1)
            ->assertJsonPath('notifications.recent.0.title', 'Youth convention');
    }

    private function buyer(): User
    {
        return User::create([
            'name' => 'API Buyer',
            'email' => 'api-buyer-'.uniqid().'@example.test',
            'password' => 'Secret@123',
            'is_active' => true,
            'member_status' => User::STATUS_ACTIVE,
        ]);
    }

    private function admin(): User
    {
        $admin = User::create([
            'name' => 'API Admin',
            'email' => 'api-admin-'.uniqid().'@example.test',
            'password' => 'Secret@123',
            'is_active' => true,
            'member_status' => User::STATUS_ACTIVE,
        ]);

        $admin->syncRoles(['admin']);

        return $admin;
    }

    private function seller(array $attributes = []): User
    {
        $seller = User::create([
            'name' => 'API Seller',
            'email' => 'api-seller-'.uniqid().'@example.test',
            'password' => 'Secret@123',
            'is_active' => true,
            'is_vendor' => true,
            'vendor_status' => 'approved',
            'member_status' => User::STATUS_ACTIVE,
        ]);

        SellerProfile::create(array_merge([
            'user_id' => $seller->getKey(),
            'display_name' => 'API Seller',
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
            'name' => 'Public listing',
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
