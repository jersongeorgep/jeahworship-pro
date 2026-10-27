<?php

namespace App\Services\Marketplace\Data;

/**
 * The outcome of a single fee calculation.
 */
class FeeBreakdown
{
    public function __construct(
        public readonly float $fee,
        public readonly float $tax,
        public readonly string $type,
        public readonly float $rate,
        public readonly ?int $ruleId = null,
        public readonly ?string $source = null,
    ) {
    }

    /**
     * Fee plus the tax charged on the fee.
     */
    public function total(): float
    {
        return round($this->fee + $this->tax, 2);
    }

    public function toArray(): array
    {
        return [
            'fee' => round($this->fee, 2),
            'tax' => round($this->tax, 2),
            'total' => $this->total(),
            'type' => $this->type,
            'rate' => $this->rate,
            'rule_id' => $this->ruleId,
            'source' => $this->source,
        ];
    }
}
