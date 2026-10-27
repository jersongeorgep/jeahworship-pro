<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Order;
use App\Models\Content; // Or whatever represents "Songs"
use App\Models\Subscription;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        // Try to get real stats, fallback to 0 if tables don't exist or models are missing
        $stats = [
            'users' => User::count(),
            'songs' => class_exists('App\Models\Content') ? Content::count() : 0,
            'revenue' => Order::where('status', 'completed')->sum('total_amount'),
            'subscriptions' => Subscription::where('status', 'active')->count(),
        ];

        $recentOrders = Order::with('user')->latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentOrders'));
    }
}
