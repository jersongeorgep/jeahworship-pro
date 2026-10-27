<?php

namespace App\Http\Controllers\Api\v1\Marketplace;

use App\Exceptions\MarketplaceException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReport;
use App\Models\ProductReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductFeedbackController extends Controller
{
    /**
     * POST /api/v1/marketplace/products/{product}/reviews
     */
    public function storeReview(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'order_id' => 'nullable|integer|exists:orders,id',
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:120',
            'body' => 'nullable|string|max:2000',
        ]);

        $buyer = $request->user();

        $order = null;

        if (! empty($data['order_id'])) {
            $order = Order::query()
                ->forBuyer((int) $buyer->getKey())
                ->where('id', $data['order_id'])
                ->first();

            abort_unless($order, 403);
        }

        if (config('marketplace.products.reviews_require_delivery', true)) {
            $delivered = Order::query()
                ->forBuyer((int) $buyer->getKey())
                ->where('status', Order::STATUS_DELIVERED)
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->getKey()))
                ->exists();

            abort_unless($delivered, 422, 'You may only review a product you received.');
        }

        $alreadyReviewed = ProductReview::query()
            ->where('product_id', $product->getKey())
            ->where('user_id', $buyer->getKey())
            ->when($order, fn ($q) => $q->where('order_id', $order->getKey()))
            ->exists();

        if ($alreadyReviewed) {
            throw MarketplaceException::make('You already reviewed this product.');
        }

        $review = ProductReview::create([
            'product_id' => $product->getKey(),
            'order_id' => $order?->getKey(),
            'user_id' => $buyer->getKey(),
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'body' => $data['body'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json(['review' => $this->shapeReview($review)], 201);
    }

    /**
     * POST /api/v1/marketplace/products/{product}/reports
     */
    public function storeReport(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'reason' => 'required|string|max:120',
            'details' => 'nullable|string|max:2000',
        ]);

        $report = ProductReport::create([
            'product_id' => $product->getKey(),
            'reported_by' => $request->user()->getKey(),
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
            'status' => 'open',
        ]);

        return response()->json([
            'report' => [
                'id' => $report->id,
                'product_id' => $report->product_id,
                'reason' => $report->reason,
                'status' => $report->status,
                'created_at' => $report->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function shapeReview(ProductReview $review): array
    {
        return [
            'id' => $review->id,
            'product_id' => $review->product_id,
            'rating' => (int) $review->rating,
            'title' => $review->title,
            'body' => $review->body,
            'status' => $review->status,
            'created_at' => $review->created_at?->toIso8601String(),
        ];
    }
}
