<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderApiController extends Controller
{
    public function index()
    {
        $orders = Order::where('user_id', Auth::id())->with('items.product')->get();
        return response()->json($orders);
    }

    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'shipping_address' => 'required|string',
            'payment_method' => 'required|string',
        ]);

        return DB::transaction(function () use ($request) {
            $totalAmount = 0;
            $itemsToCreate = [];

            foreach ($request->items as $itemData) {
                $product = Product::lockForUpdate()->findOrFail($itemData['product_id']);
                
                if ($product->stock < $itemData['quantity']) {
                    throw new \Exception("Product {$product->name} is out of stock.");
                }

                $price = $product->price;
                $lineTotal = $price * $itemData['quantity'];
                $totalAmount += $lineTotal;

                $itemsToCreate[] = [
                    'product_id' => $product->id,
                    'vendor_id' => $product->vendor_id,
                    'quantity' => $itemData['quantity'],
                    'price' => $price,
                ];

                // Deduct stock
                $product->stock -= $itemData['quantity'];
                $product->save();
            }

            $order = Order::create([
                'user_id' => Auth::id(),
                'total_amount' => $totalAmount,
                'status' => 'pending',
                'payment_status' => 'pending',
                'shipping_address' => $request->shipping_address,
                'payment_method' => $request->payment_method,
            ]);

            foreach ($itemsToCreate as $item) {
                $item['order_id'] = $order->id;
                OrderItem::create($item);
            }

            return response()->json(['message' => 'Order placed successfully', 'order' => $order->load('items')], 201);
        });
    }

    public function vendorOrders()
    {
        $user = Auth::user();
        if (!$user->is_vendor) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $orders = OrderItem::where('vendor_id', $user->id)
            ->with(['order.user', 'product'])
            ->get();
            
        return response()->json($orders);
    }
}
