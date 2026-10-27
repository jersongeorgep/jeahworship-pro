<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlatformFeeRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'side',
        'type',
        'value',
        'marketplace_category_id',
        'seller_id',
        'min_fee',
        'max_fee',
        'tax_percent',
        'priority',
        'is_active',
        'effective_from',
        'effective_to',
        'description',
    ];

    protected $casts = [
        'value' => 'decimal:4',
        'min_fee' => 'decimal:2',
        'max_fee' => 'decimal:2',
        'tax_percent' => 'decimal:2',
        'priority' => 'integer',
        'is_active' => 'boolean',
        'effective_from' => 'datetime',
        'effective_to' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(MarketplaceCategory::class, 'marketplace_category_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * Whether the rule is inside its effective window.
     */
    public function isEffective(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();

        if ($this->effective_from && $now->lt($this->effective_from)) {
            return false;
        }

        if ($this->effective_to && $now->gt($this->effective_to)) {
            return false;
        }

        return true;
    }
}
