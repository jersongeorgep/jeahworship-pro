<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;

class AdminVendorController extends Controller
{
    /**
     * List all pending vendors
     */
    public function index()
    {
        $pendingVendors = User::where('is_vendor', true)
            ->where('vendor_status', 'pending')
            ->get();

        return response()->json($pendingVendors);
    }

    /**
     * Approve a vendor
     */
    public function approve($id)
    {
        $user = User::findOrFail($id);

        if (!$user->is_vendor) {
            return response()->json(['error' => 'User is not a vendor request'], 400);
        }

        $user->vendor_status = 'approved';
        $user->syncRoles(['vendor']); // Remove 'user', add 'vendor'
        $user->save();

        return response()->json(['message' => 'Vendor approved successfully', 'user' => $user]);
    }

    /**
     * Reject a vendor
     */
    public function reject($id)
    {
        $user = User::findOrFail($id);

        if (!$user->is_vendor) {
            return response()->json(['error' => 'User is not a vendor request'], 400);
        }

        $user->vendor_status = 'rejected';
        $user->save();

        return response()->json(['message' => 'Vendor rejected', 'user' => $user]);
    }
}
