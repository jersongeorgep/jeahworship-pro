<?php

namespace App\Http\Controllers\API\v1\Marketplace;

use App\Http\Controllers\Controller;
use App\Http\Resources\MarketplaceOrderResource;
use App\Models\Order;
use App\Services\Marketplace\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    /**
     * GET /api/v1/marketplace/orders — the orders of the buyer.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => 'nullable|string|max:32',
            'per_page' => 'nullable|integer|min:1|max:60',
            'page' => 'nullable|integer|min:1',
        ]);

        $orders = Order::query()
            ->forBuyer((int) $request->user()->getKey())
            ->with(['items', 'seller'])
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
     * GET /api/v1/marketplace/orders/{order}
     */
    public function show(Request $request, Order $order): MarketplaceOrderResource
    {
        $this->assertBuyer($request, $order);

        return new MarketplaceOrderResource($order->load(['items', 'seller', 'events']));
    }

    /**
     * POST /api/v1/marketplace/orders/{order}/cancel
     */
    public function cancel(Request $request, Order $order): JsonResponse
    {
        $this->assertBuyer($request, $order);

        $data = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $this->orders->cancelByBuyer($order, $request->user(), $data['reason']);

        return response()->json(['order' => new MarketplaceOrderResource($order->refresh()->load('items'))]);
    }

    /**
     * POST /api/v1/marketplace/orders/{order}/return
     */
    public function return(Request $request, Order $order): JsonResponse
    {
        $this->assertBuyer($request, $order);

        $data = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $this->orders->requestReturn($order, $request->user(), $data['reason']);

        return response()->json(['order' => new MarketplaceOrderResource($order->refresh()->load('items'))]);
    }

    private function assertBuyer(Request $request, Order $order): void
    {
        abort_unless((int) $order->user_id === (int) $request->user()->getKey(), 403);
    }
}
