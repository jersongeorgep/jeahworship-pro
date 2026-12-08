<?php

namespace App\Http\Controllers\Api\v1\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\SellerProfile;
use App\Services\Marketplace\SellerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerController extends Controller
{
    public function __construct(private readonly SellerService $sellers) {}

    /**
     * GET /api/v1/marketplace/seller/profile
     */
    public function show(Request $request): JsonResponse
    {
        $profile = $this->sellers->findProfile($request->user());

        // Treat empty placeholder rows (without a display_name) as not yet applied.
        if (! $profile || (empty($profile->display_name) && $profile->status === 'pending')) {
            return response()->json([
                'seller' => null,
                'has_applied' => false,
                'can_sell' => false,
                'status' => 'none',
            ]);
        }

        return response()->json([
            'seller' => $this->shape($profile, true),
            'has_applied' => true,
            'can_sell' => $profile->isApproved(),
            'status' => $profile->status,
        ]);
    }

    /**
     * POST /api/v1/marketplace/seller/apply
     */
    public function apply(Request $request): JsonResponse
    {
        $data = $request->validate([
            'display_name' => 'required|string|max:120',
            'business_name' => 'nullable|string|max:180',
            'bio' => 'nullable|string|max:2000',
            'phone' => 'nullable|string|max:20',
            'gst_number' => 'nullable|string|max:20',
            'pan_number' => 'nullable|string|max:20',
            'bank_account_name' => 'nullable|string|max:120',
            'bank_account_last4' => 'nullable|string|size:4',
            'bank_ifsc' => 'nullable|string|max:20',
            'upi_id' => 'nullable|string|max:120',
        ]);

        $profile = $this->sellers->apply($request->user(), $data);

        return response()->json([
            'message' => $profile->isApproved()
                ? 'Your seller profile has been updated.'
                : 'Your seller upgrade request was submitted! An administrator will review it shortly.',
            'seller' => $this->shape($profile, true),
            'has_applied' => true,
            'can_sell' => $profile->isApproved(),
            'status' => $profile->status,
        ]);
    }

    /**
     * GET /api/v1/marketplace/sellers/{seller} — the public seller page.
     */
    public function showPublic(Request $request, int $seller): JsonResponse
    {
        $profile = SellerProfile::query()
            ->where('user_id', $seller)
            ->where('status', 'approved')
            ->first();

        abort_unless($profile, 404);

        return response()->json(['seller' => $this->shape($profile, false)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function shape(SellerProfile $profile, bool $includePrivate = false): array
    {
        $base = [
            'id' => $profile->id,
            'user_id' => $profile->user_id,
            'display_name' => $profile->display_name,
            'business_name' => $profile->business_name,
            'bio' => $profile->bio,
            'phone' => $profile->phone,
            'status' => $profile->status,
            'rejection_reason' => $profile->rejection_reason,
            'total_listings' => (int) $profile->total_listings,
            'total_sold' => (int) $profile->total_sold,
            'rating_average' => (float) $profile->rating_average,
            'approved_at' => $profile->approved_at?->toIso8601String(),
            'created_at' => $profile->created_at?->toIso8601String(),
        ];

        if ($includePrivate) {
            $base['upi_id'] = $profile->upi_id;
            $base['gst_number'] = $profile->gst_number;
            $base['pan_number'] = $profile->pan_number;
        }

        return $base;
    }
}
