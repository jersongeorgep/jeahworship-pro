<?php

namespace App\Http\Controllers\Admin\Api\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceSetting;
use App\Models\PlatformFeeRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeeRuleController extends Controller
{
    /**
     * GET /api/admin/v1/marketplace/fee-rules
     */
    public function index(Request $request): JsonResponse
    {
        $rules = PlatformFeeRule::query()
            ->with(['category', 'seller'])
            ->when($request->filled('side'), fn ($q) => $q->where('side', $request->string('side')->toString()))
            ->when($request->filled('seller_id'), fn ($q) => $q->where('seller_id', $request->integer('seller_id')))
            ->when($request->boolean('active_only'), fn ($q) => $q->where('is_active', true))
            ->orderByDesc('priority')
            ->latest('id')
            ->get()
            ->map(fn (PlatformFeeRule $rule) => [
                'id' => $rule->id,
                'side' => $rule->side,
                'type' => $rule->type,
                'value' => (float) $rule->value,
                'marketplace_category_id' => $rule->marketplace_category_id,
                'seller_id' => $rule->seller_id,
                'min_fee' => $rule->min_fee !== null ? (float) $rule->min_fee : null,
                'max_fee' => $rule->max_fee !== null ? (float) $rule->max_fee : null,
                'tax_percent' => (float) $rule->tax_percent,
                'priority' => (int) $rule->priority,
                'is_active' => (bool) $rule->is_active,
                'is_effective' => $rule->isEffective(),
                'effective_from' => $rule->effective_from?->toIso8601String(),
                'effective_to' => $rule->effective_to?->toIso8601String(),
                'description' => $rule->description,
            ]);

        return response()->json(['data' => $rules]);
    }

    /**
     * POST /api/admin/v1/marketplace/fee-rules
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'side' => 'required|string|in:buyer,seller',
            'type' => 'required|string|in:fixed,percentage',
            'value' => 'required|numeric|min:0',
            'marketplace_category_id' => 'nullable|integer|exists:marketplace_categories,id',
            'seller_id' => 'nullable|integer|exists:users,id',
            'min_fee' => 'nullable|numeric|min:0',
            'max_fee' => 'nullable|numeric|min:0',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'priority' => 'nullable|integer|min:0|max:1000',
            'is_active' => 'nullable|boolean',
            'effective_from' => 'nullable|date',
            'effective_to' => 'nullable|date|after:effective_from',
            'description' => 'nullable|string|max:255',
        ]);

        $rule = PlatformFeeRule::create($data + ['is_active' => $data['is_active'] ?? true]);

        return response()->json(['fee_rule' => $rule], 201);
    }

    /**
     * PUT /api/admin/v1/marketplace/fee-rules/{feeRule}
     */
    public function update(Request $request, PlatformFeeRule $feeRule): JsonResponse
    {
        $data = $request->validate([
            'side' => 'sometimes|string|in:buyer,seller',
            'type' => 'sometimes|string|in:fixed,percentage',
            'value' => 'sometimes|numeric|min:0',
            'marketplace_category_id' => 'nullable|integer|exists:marketplace_categories,id',
            'seller_id' => 'nullable|integer|exists:users,id',
            'min_fee' => 'nullable|numeric|min:0',
            'max_fee' => 'nullable|numeric|min:0',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'priority' => 'nullable|integer|min:0|max:1000',
            'is_active' => 'nullable|boolean',
            'effective_from' => 'nullable|date',
            'effective_to' => 'nullable|date|after:effective_from',
            'description' => 'nullable|string|max:255',
        ]);

        $feeRule->update($data);

        return response()->json(['fee_rule' => $feeRule->refresh()]);
    }

    /**
     * DELETE /api/admin/v1/marketplace/fee-rules/{feeRule}
     */
    public function destroy(Request $request, PlatformFeeRule $feeRule): JsonResponse
    {
        $feeRule->delete();

        return response()->json(['message' => 'The fee rule was removed.']);
    }

    /**
     * GET /api/admin/v1/marketplace/settings
     */
    public function settings(Request $request): JsonResponse
    {
        $settings = MarketplaceSetting::query()
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->map(fn (MarketplaceSetting $setting) => [
                'id' => $setting->id,
                'key' => $setting->key,
                'value' => $setting->value,
                'type' => $setting->type,
                'label' => $setting->label,
                'group' => $setting->group,
                'description' => $setting->description,
                'updated_at' => $setting->updated_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $settings]);
    }

    /**
     * PUT /api/admin/v1/marketplace/settings
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string|max:120',
            'settings.*.value' => 'nullable',
            'settings.*.type' => 'nullable|string|in:string,int,float,bool,json',
            'settings.*.label' => 'nullable|string|max:255',
            'settings.*.group' => 'nullable|string|max:120',
            'settings.*.description' => 'nullable|string|max:1000',
        ]);

        foreach ($data['settings'] as $setting) {
            MarketplaceSetting::updateOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => is_array($setting['value'] ?? null) ? json_encode($setting['value']) : ($setting['value'] ?? null),
                    'type' => $setting['type'] ?? 'string',
                    'label' => $setting['label'] ?? null,
                    'group' => $setting['group'] ?? 'general',
                    'description' => $setting['description'] ?? null,
                    'updated_by' => $request->user()->getKey(),
                ]
            );
        }

        return response()->json(['message' => 'The marketplace settings were saved.']);
    }
}
