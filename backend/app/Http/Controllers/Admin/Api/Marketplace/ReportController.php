<?php

namespace App\Http\Controllers\Admin\Api\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\ProductReport;
use App\Models\ProductReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * GET /api/admin/v1/marketplace/reports
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => 'nullable|string|max:32',
            'product_id' => 'nullable|integer|exists:products,id',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $reports = ProductReport::query()
            ->with(['product', 'reporter'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['product_id'] ?? null, fn ($q, $productId) => $q->where('product_id', $productId))
            ->latest('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        $reports->setCollection($reports->getCollection()->map(fn (ProductReport $report) => [
            'id' => $report->id,
            'product_id' => $report->product_id,
            'product_name' => $report->product?->name,
            'reported_by' => $report->reported_by,
            'reporter_name' => $report->reporter?->name,
            'reason' => $report->reason,
            'details' => $report->details,
            'status' => $report->status,
            'resolution' => $report->resolution,
            'created_at' => $report->created_at?->toIso8601String(),
        ])->values());

        return response()->json($reports);
    }

    /**
     * POST /api/admin/v1/marketplace/reports/{report}/resolve
     */
    public function resolveReport(Request $request, ProductReport $report): JsonResponse
    {
        $data = $request->validate([
            'status' => 'required|string|in:open,reviewing,resolved,dismissed',
            'resolution' => 'nullable|string|max:1000',
        ]);

        $report->update([
            'status' => $data['status'],
            'resolution' => $data['resolution'] ?? null,
            'resolved_by' => $request->user()->getKey(),
            'resolved_at' => now(),
        ]);

        return response()->json(['report' => $report->refresh()]);
    }

    /**
     * GET /api/admin/v1/marketplace/reviews
     */
    public function reviews(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => 'nullable|string|max:32',
            'product_id' => 'nullable|integer|exists:products,id',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $reviews = ProductReview::query()
            ->with(['product', 'user'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['product_id'] ?? null, fn ($q, $productId) => $q->where('product_id', $productId))
            ->latest('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        $reviews->setCollection($reviews->getCollection()->map(fn (ProductReview $review) => [
            'id' => $review->id,
            'product_id' => $review->product_id,
            'product_name' => $review->product?->name,
            'user_id' => $review->user_id,
            'user_name' => $review->user?->name,
            'rating' => (int) $review->rating,
            'title' => $review->title,
            'body' => $review->body,
            'status' => $review->status,
            'created_at' => $review->created_at?->toIso8601String(),
        ])->values());

        return response()->json($reviews);
    }

    /**
     * POST /api/admin/v1/marketplace/reviews/{review}/moderate
     */
    public function moderateReview(Request $request, ProductReview $review): JsonResponse
    {
        $data = $request->validate([
            'status' => 'required|string|in:pending,approved,rejected',
        ]);

        $review->update([
            'status' => $data['status'],
            'moderated_by' => $request->user()->getKey(),
            'moderated_at' => now(),
        ]);

        return response()->json(['review' => $review->refresh()]);
    }
}
