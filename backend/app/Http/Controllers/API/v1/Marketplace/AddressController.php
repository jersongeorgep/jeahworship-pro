<?php

namespace App\Http\Controllers\API\v1\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    /**
     * GET /api/v1/marketplace/addresses
     */
    public function index(Request $request): JsonResponse
    {
        $addresses = Address::query()
            ->forUser((int) $request->user()->getKey())
            ->orderByDesc('is_default')
            ->latest('id')
            ->get()
            ->map(fn (Address $address) => $this->shape($address));

        return response()->json(['data' => $addresses]);
    }

    /**
     * POST /api/v1/marketplace/addresses
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'label' => 'nullable|string|max:64',
            'recipient_name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'line1' => 'required|string|max:255',
            'line2' => 'nullable|string|max:255',
            'area' => 'nullable|string|max:120',
            'city' => 'required|string|max:120',
            'state' => 'required|string|max:120',
            'pincode' => 'required|string|max:12',
            'country' => 'nullable|string|max:80',
            'landmark' => 'nullable|string|max:255',
            'is_default' => 'nullable|boolean',
            'type' => 'nullable|string|in:shipping,billing',
        ]);

        if ($data['is_default'] ?? false) {
            Address::query()->forUser((int) $request->user()->getKey())->update(['is_default' => false]);
        }

        $address = Address::create($data + ['user_id' => $request->user()->getKey()]);

        return response()->json(['address' => $this->shape($address)], 201);
    }

    /**
     * PUT /api/v1/marketplace/addresses/{address}
     */
    public function update(Request $request, Address $address): JsonResponse
    {
        $this->assertOwner($request, $address);

        $data = $request->validate([
            'label' => 'nullable|string|max:64',
            'recipient_name' => 'sometimes|string|max:120',
            'phone' => 'sometimes|string|max:20',
            'line1' => 'sometimes|string|max:255',
            'line2' => 'nullable|string|max:255',
            'area' => 'nullable|string|max:120',
            'city' => 'sometimes|string|max:120',
            'state' => 'sometimes|string|max:120',
            'pincode' => 'sometimes|string|max:12',
            'country' => 'nullable|string|max:80',
            'landmark' => 'nullable|string|max:255',
            'is_default' => 'nullable|boolean',
            'type' => 'nullable|string|in:shipping,billing',
        ]);

        if ($data['is_default'] ?? false) {
            Address::query()->forUser((int) $request->user()->getKey())->update(['is_default' => false]);
        }

        $address->update($data);

        return response()->json(['address' => $this->shape($address->refresh())]);
    }

    /**
     * DELETE /api/v1/marketplace/addresses/{address}
     */
    public function destroy(Request $request, Address $address): JsonResponse
    {
        $this->assertOwner($request, $address);

        $address->delete();

        return response()->json(['message' => 'The address was removed.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function shape(Address $address): array
    {
        return [
            'id' => $address->id,
            'label' => $address->label,
            'recipient_name' => $address->recipient_name,
            'phone' => $address->phone,
            'line1' => $address->line1,
            'line2' => $address->line2,
            'area' => $address->area,
            'city' => $address->city,
            'state' => $address->state,
            'pincode' => $address->pincode,
            'country' => $address->country,
            'landmark' => $address->landmark,
            'is_default' => (bool) $address->is_default,
            'type' => $address->type,
            'created_at' => $address->created_at?->toIso8601String(),
        ];
    }

    private function assertOwner(Request $request, Address $address): void
    {
        abort_unless((int) $address->user_id === (int) $request->user()->getKey(), 403);
    }
}
