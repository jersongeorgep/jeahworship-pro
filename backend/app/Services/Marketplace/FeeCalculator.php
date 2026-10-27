<?php

namespace App\Services\Marketplace;

use App\Models\PlatformFeeRule;
use App\Services\Marketplace\Data\FeeBreakdown;
use App\Services\Marketplace\Data\FeeRule;

/**
 * Resolves the platform fee for a buyer or a seller.
 *
 * The platform_fee_rules table wins over the configuration file when
 * MARKETPLACE_USE_FEE_RULES is on. A rule may be narrowed to a seller, a
 * category or both; the most specific matching rule is applied.
 */
class FeeCalculator
{
    public const SIDE_BUYER = 'buyer';

    public const SIDE_SELLER = 'seller';

    public function buyer(float $amount, ?int $sellerId = null, ?int $categoryId = null): FeeBreakdown
    {
        return $this->ruleFor(self::SIDE_BUYER, $sellerId, $categoryId)->apply($amount);
    }

    public function seller(float $amount, ?int $sellerId = null, ?int $categoryId = null): FeeBreakdown
    {
        return $this->ruleFor(self::SIDE_SELLER, $sellerId, $categoryId)->apply($amount);
    }

    public function ruleFor(string $side, ?int $sellerId = null, ?int $categoryId = null): FeeRule
    {
        if (config('marketplace.use_fee_rules_table', true)) {
            $rule = $this->databaseRule($side, $sellerId, $categoryId);

            if ($rule) {
                return $rule;
            }
        }

        return $this->configuredRule($side);
    }

    /**
     * Find the most specific active rule for the given side.
     */
    private function databaseRule(string $side, ?int $sellerId, ?int $categoryId): ?FeeRule
    {
        $query = PlatformFeeRule::query()
            ->where('side', $side)
            ->where('is_active', true)
            ->where(function ($q) use ($sellerId) {
                $q->whereNull('seller_id');

                if ($sellerId !== null) {
                    $q->orWhere('seller_id', $sellerId);
                }
            })
            ->where(function ($q) use ($categoryId) {
                $q->whereNull('marketplace_category_id');

                if ($categoryId !== null) {
                    $q->orWhere('marketplace_category_id', $categoryId);
                }
            })
            ->where(function ($q) {
                $q->whereNull('effective_from')->orWhere('effective_from', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', now());
            })
            ->orderByDesc('priority')
            ->orderByRaw('seller_id is null')
            ->orderByRaw('marketplace_category_id is null');

        $rule = $query->first();

        if (! $rule) {
            return null;
        }

        return new FeeRule(
            side: $side,
            type: $rule->type,
            value: (float) $rule->value,
            min: (float) ($rule->min_fee ?? 0),
            max: (float) ($rule->max_fee ?? 0),
            taxPercent: (float) $rule->tax_percent,
            ruleId: $rule->id,
            source: 'database',
        );
    }

    /**
     * The fallback rule from config/marketplace.php.
     */
    private function configuredRule(string $side): FeeRule
    {
        $config = (array) config("marketplace.{$side}_fee", []);

        return new FeeRule(
            side: $side,
            type: (string) ($config['type'] ?? 'percentage'),
            value: (float) ($config['value'] ?? 0),
            min: (float) ($config['min'] ?? 0),
            max: (float) ($config['max'] ?? 0),
            taxPercent: (float) ($config['tax_percent'] ?? 0),
            ruleId: null,
            source: 'config',
        );
    }
}
