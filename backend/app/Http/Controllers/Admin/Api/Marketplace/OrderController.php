<?php

namespace App\Http\Controllers\Admin\Api\Marketplace;

use App\Http\Controllers\Controller;
use App\Http\Resources\MarketplaceOrderResource;
use App\Models\Order;
use App\Services\Marketplace\SettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly SettlementService $settlement) {}

    /**
     * GET /api/admin/v1/marketplace/orders
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:32',
            'payment_status' => 'nullable|string|max:32',
            'settlement_status' => 'nullable|string|max:32',
            'seller_id' => 'nullable|integer|exists:users,id',
            'buyer_id' => 'nullable|integer|exists:users,id',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $orders = Order::query()
            ->with(['items', 'seller', 'user'])
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('order_number', 'like', "%{$search}%")
                        ->orWhere('payment_reference', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['payment_status'] ?? null, fn ($q, $status) => $q->where('payment_status', $status))
            ->when($filters['settlement_status'] ?? null, fn ($q, $status) => $q->where('settlement_status', $status))
            ->when($filters['seller_id'] ?? null, fn ($q, $sellerId) => $q->where('seller_id', $sellerId))
            ->when($filters['buyer_id'] ?? null, fn ($q, $buyerId) => $q->where('user_id', $buyerId))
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
     * GET /api/admin/v1/marketplace/orders/{order}
     */
    public function show(Request $request, Order $order): MarketplaceOrderResource
    {
        return new MarketplaceOrderResource($order->load(['items', 'seller', 'user', 'events']));
    }

    /**
     * POST /api/admin/v1/marketplace/orders/{order}/release-settlement
     */
    public function releaseSettlement(Request $request, Order $order): JsonResponse
    {
        $this->settlement->release($order);

        return response()->json(['order' => new MarketplaceOrderResource($order->refresh()->load('items'))]);
    }

    /**
     * POST /api/admin/v1/marketplace/settlement/release-due
     */
    public function releaseDue(Request $request): JsonResponse
    {
        $released = $this->settlement->releaseDue();

        return response()->json(['released' => $released]);
    }
}
