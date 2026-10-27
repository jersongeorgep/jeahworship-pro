<?php

namespace App\Http\Controllers\Api\v1\Marketplace;

use App\Http\Controllers\Controller;
use App\Http\Resources\MarketplaceCheckoutResource;
use App\Models\Checkout;
use App\Services\Marketplace\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout) {}

    /**
     * POST /api/v1/marketplace/checkout — turn the cart into a checkout.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address_id' => 'nullable|integer|exists:addresses,id',
            'coupon_code' => 'nullable|string|max:64',
            'payment_method' => 'nullable|string|max:32',
            'notes' => 'nullable|string|max:1000',
            'address' => 'nullable|array',
            'address.recipient_name' => 'required_with:address|string|max:255',
            'address.phone' => 'required_with:address|string|max:20',
            'address.line1' => 'required_with:address|string|max:255',
            'address.city' => 'required_with:address|string|max:120',
            'address.state' => 'required_with:address|string|max:120',
            'address.pincode' => 'required_with:address|string|max:12',
        ]);

        $result = $this->checkout->create($request->user(), $data);

        return response()->json([
            'checkout' => new MarketplaceCheckoutResource($result['checkout']),
            'payment' => $result['payment']->toArray(),
            'totals' => $result['quote']->toArray(),
        ], 201);
    }

    /**
     * GET /api/v1/marketplace/checkouts/{checkout}
     */
    public function show(Request $request, Checkout $checkout): MarketplaceCheckoutResource
    {
        $this->assertOwner($request, $checkout);

        return new MarketplaceCheckoutResource($checkout->load(['orders.items', 'orders.seller']));
    }

    /**
     * POST /api/v1/marketplace/checkouts/{checkout}/pay
     */
    public function pay(Request $request, Checkout $checkout): JsonResponse
    {
        $this->assertOwner($request, $checkout);

        $data = $request->validate([
            'gateway_payment_id' => 'nullable|string|max:191',
            'gateway_order_id' => 'nullable|string|max:191',
            'signature' => 'nullable|string|max:255',
            'method' => 'nullable|string|max:32',
        ]);

        $this->checkout->pay($request->user(), $checkout, $data);

        return response()->json([
            'checkout' => new MarketplaceCheckoutResource($checkout->refresh()->load(['orders.items', 'orders.seller'])),
        ]);
    }

    /**
     * POST /api/v1/marketplace/checkouts/{checkout}/cancel
     */
    public function cancel(Request $request, Checkout $checkout): JsonResponse
    {
        $this->assertOwner($request, $checkout);

        $data = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $this->checkout->cancel($request->user(), $checkout, $data['reason'] ?? null);

        return response()->json([
            'checkout' => new MarketplaceCheckoutResource($checkout->refresh()),
        ]);
    }

    /**
     * GET /api/v1/marketplace/checkouts — the checkout history of the buyer.
     */
    public function index(Request $request): JsonResponse
    {
        $checkouts = Checkout::query()
            ->where('buyer_id', $request->user()->getKey())
            ->with(['orders'])
            ->latest('id')
            ->paginate((int) $request->integer('per_page', 15));

        $checkouts->setCollection(
            collect(
                MarketplaceCheckoutResource::collection($checkouts->getCollection())->resolve($request)
            )->values()
        );

        return response()->json($checkouts);
    }

    private function assertOwner(Request $request, Checkout $checkout): void
    {
        abort_unless((int) $checkout->buyer_id === (int) $request->user()->getKey(), 403);
    }
}
