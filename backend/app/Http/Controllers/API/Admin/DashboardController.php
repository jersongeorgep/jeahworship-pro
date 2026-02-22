<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\JeahBook;
use App\Models\Product;
use App\Models\User;
use App\Models\Order;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users' => User::count(),
            'total_books' => JeahBook::count(),
            'total_products' => Product::count(),
            'total_orders' => Order::count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'active_vendors' => User::where('is_vendor', true)->where('vendor_status', 'active')->count(),
        ];

        $categories = Category::withCount('books')
            ->with(['books' => function($q) { $q->limit(5); }])
            ->get();

        return response()->json([
            'stats' => $stats,
            'categories' => $categories
        ]);
    }

    public function categoriesWithBooks()
    {
        return response()->json(Category::with('books')->get());
    }
}
