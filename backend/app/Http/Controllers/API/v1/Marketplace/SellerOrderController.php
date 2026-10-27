<?php

namespace App\Http\Controllers\Api\v1\Marketplace;

use App\Http\Controllers\Controller;
use App\Http\Resources\MarketplaceOrderResource;
use App\Models\Order;
use App\Services\Marketplace\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerOrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    /**
     * GET /api/v1/marketplace/seller/orders — the orders of the seller.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => 'nullable|string|max:32',
            'per_page' => 'nullable|integer|min:1|max:60',
        ]);

        $orders = Order::query()
            ->forSeller((int) $request->user()->getKey())
            ->with(['items', 'user'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        $orders->setCollection(
            collect(
                MarketplaceOrderResource::collection($orders->getCollection())->resolve($request)
            )->values()
        );

        return response()->json($orders);
    }

    /**
     * GET /api/v1/marketplace/seller/orders/{order}
     */
    public function show(Request $request, Order $order): MarketplaceOrderResource
    {
        $this->assertSeller($request, $order);

        return new MarketplaceOrderResource($order->load(['items', 'user', 'events']));
    }

    /**
     * POST /api/v1/marketplace/seller/orders/{order}/accept
     */
    public function accept(Request $request, Order $order): JsonResponse
    {
        $this->assertSeller($request, $order);

        $this->orders->accept($order, $request->user());

        return response()->json(['order' => new MarketplaceOrderResource($order->refresh()->load('items'))]);
    }

    /**
     * POST /api/v1/marketplace/seller/orders/{order}/reject
     */
    public function reject(Request $request, Order $order): JsonResponse
    {
        $this->assertSeller($request, $order);

        $data = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $this->orders->reject($order, $request->user(), $data['reason']);

        return response()->json(['order' => new MarketplaceOrderResource($order->refresh()->load('items'))]);
    }

    /**
     * POST /api/v1/marketplace/seller/orders/{order}/process
     */
    public function process(Request $request, Order $order): JsonResponse
    {
        $this->assertSeller($request, $order);

        $this->orders->markProcessing($order, $request->user());

        return response()->json(['order' => new MarketplaceOrderResource($order->refresh()->load('items'))]);
    }

    /**
     * POST /api/v1/marketplace/seller/orders/{order}/ship
     */
    public function ship(Request $request, Order $order): JsonResponse
    {
        $this->assertSeller($request, $order);

        $data = $request->validate([
            'carrier' => 'nullable|string|max:120',
            'tracking_number' => 'nullable|string|max:120',
            'tracking_url' => 'nullable|string|max:255',
        ]);

        $this->orders->ship($order, $request->user(), $data);

        return response()->json(['order' => new MarketplaceOrderResource($order->refresh()->load('items'))]);
    }

    /**
     * POST /api/v1/marketplace/seller/orders/{order}/deliver
     */
    public function deliver(Request $request, Order $order): JsonResponse
    {
        $this->assertSeller($request, $order);

        $this->orders->deliver($order, $request->user());

        return response()->json(['order' => new MarketplaceOrderResource($order->refresh()->load('items'))]);
    }

    private function assertSeller(Request $request, Order $order): void
    {
        abort_unless((int) $order->seller_id === (int) $request->user()->getKey(), 403);
    }
}
