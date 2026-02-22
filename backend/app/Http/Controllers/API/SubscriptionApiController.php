<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class SubscriptionApiController extends Controller
{
    public function subscribe(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'payment_id' => 'required|string',
            'plan_type' => 'required|in:yearly',
            'amount' => 'required|numeric',
        ]);

        $startDate = Carbon::now();
        $endDate = $startDate->copy()->addYear();

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_type' => $request->plan_type,
            'amount' => $request->amount,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'active',
            'payment_id' => $request->payment_id,
        ]);

        // Update user to vendor status
        $user->is_vendor = true;
        $user->vendor_status = 'active';
        $user->save();

        return response()->json(['message' => 'Subscription successful', 'data' => $subscription]);
    }

    public function status()
    {
        $subscription = Subscription::where('user_id', Auth::id())
            ->orderBy('id', 'desc')
            ->first();

        return response()->json($subscription);
    }
}
