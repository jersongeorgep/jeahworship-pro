<?php

namespace App\Http\Controllers\Admin\Api\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\SellerProfile;
use App\Services\Marketplace\SellerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerController extends Controller
{
    public function __construct(private readonly SellerService $sellers) {}

    /**
     * GET /api/admin/v1/marketplace/sellers
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:pending,approved,suspended,rejected',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $sellers = SellerProfile::query()
            ->with('user')
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('display_name', 'like', "%{$search}%")
                        ->orWhere('business_name', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        $sellers->setCollection($sellers->getCollection()->map(fn (SellerProfile $seller) => [
            'id' => $seller->id,
            'user_id' => $seller->user_id,
            'display_name' => $seller->display_name,
            'business_name' => $seller->business_name,
            'phone' => $seller->phone,
            'gst_number' => $seller->gst_number,
            'status' => $seller->status,
            'rejection_reason' => $seller->rejection_reason,
            'total_listings' => (int) $seller->total_listings,
            'total_sold' => (int) $seller->total_sold,
            'member' => $seller->user ? [
                'id' => $seller->user->id,
                'name' => $seller->user->name,
                'email' => $seller->user->email,
            ] : null,
            'created_at' => $seller->created_at?->toIso8601String(),
        ])->values());

        return response()->json($sellers);
    }

    /**
     * POST /api/admin/v1/marketplace/sellers/{seller}/approve
     */
    public function approve(Request $request, SellerProfile $seller): JsonResponse
    {
        $this->sellers->approve($seller, $request->user());

        return response()->json(['seller' => $seller->refresh()]);
    }

    /**
     * POST /api/admin/v1/marketplace/sellers/{seller}/reject
     */
    public function reject(Request $request, SellerProfile $seller): JsonResponse
    {
        $data = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $this->sellers->reject($seller, $request->user(), $data['reason']);

        return response()->json(['seller' => $seller->refresh()]);
    }

    /**
     * POST /api/admin/v1/marketplace/sellers/{seller}/suspend
     */
    public function suspend(Request $request, SellerProfile $seller): JsonResponse
    {
        $data = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $this->sellers->suspend($seller, $request->user(), $data['reason']);

        return response()->json(['seller' => $seller->refresh()]);
    }
}
