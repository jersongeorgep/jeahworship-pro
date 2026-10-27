<?php

namespace App\Http\Controllers\Api\v1\Marketplace;

use App\Http\Controllers\Controller;
use App\Services\Marketplace\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    /**
     * GET /api/v1/marketplace/cart
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->cart->summary($request->user()));
    }

    /**
     * POST /api/v1/marketplace/cart
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'product_variation_id' => 'nullable|integer|exists:product_variations,id',
            'quantity' => 'nullable|integer|min:1',
        ]);

        $this->cart->add(
            $request->user(),
            (int) $data['product_id'],
            (int) ($data['quantity'] ?? 1),
            isset($data['product_variation_id']) ? (int) $data['product_variation_id'] : null,
        );

        return response()->json($this->cart->summary($request->user()));
    }

    /**
     * PATCH /api/v1/marketplace/cart/{item}
     */
    public function update(Request $request, int $item): JsonResponse
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $this->cart->update($request->user(), $item, (int) $data['quantity']);

        return response()->json($this->cart->summary($request->user()));
    }

    /**
     * DELETE /api/v1/marketplace/cart/{item}
     */
    public function destroy(Request $request, int $item): JsonResponse
    {
        $this->cart->remove($request->user(), $item);

        return response()->json($this->cart->summary($request->user()));
    }

    /**
     * DELETE /api/v1/marketplace/cart
     */
    public function clear(Request $request): JsonResponse
    {
        $this->cart->clear($request->user());

        return response()->json($this->cart->summary($request->user()));
    }
}
