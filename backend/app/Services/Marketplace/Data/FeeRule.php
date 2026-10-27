<?php

namespace App\Services\Marketplace\Data;

/**
 * A resolved fee rule, either taken from the platform_fee_rules table or
 * from the configuration file.
 */
class FeeRule
{
    public function __construct(
        public readonly string $side,
        public readonly string $type,
        public readonly float $value,
        public readonly float $min = 0.0,
        public readonly float $max = 0.0,
        public readonly float $taxPercent = 0.0,
        public readonly ?int $ruleId = null,
        public readonly ?string $source = null,
    ) {
    }

    /**
     * Calculate the fee for the given amount, clamped by the min/max of the
     * rule.
     */
    public function apply(float $amount): FeeBreakdown
    {
        $fee = $this->type === 'fixed'
            ? $this->value
            : round($amount * $this->value / 100, 2);

        if ($this->min > 0) {
            $fee = max($fee, $this->min);
        }

        if ($this->max > 0) {
            $fee = min($fee, $this->max);
        }

        $fee = round(max($fee, 0), 2);
        $tax = round($fee * $this->taxPercent / 100, 2);

        return new FeeBreakdown(
            fee: $fee,
            tax: $tax,
            type: $this->type,
            rate: $this->value,
            ruleId: $this->ruleId,
            source: $this->source,
        );
    }
}
