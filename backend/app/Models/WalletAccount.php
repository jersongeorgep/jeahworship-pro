<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WalletAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'currency',
        'balance_available',
        'balance_pending',
        'balance_withdrawn',
        'total_earned',
        'total_fees',
        'total_refunded',
        'status',
        'frozen_reason',
        'last_transaction_at',
    ];

    protected $casts = [
        'balance_available' => 'decimal:2',
        'balance_pending' => 'decimal:2',
        'balance_withdrawn' => 'decimal:2',
        'total_earned' => 'decimal:2',
        'total_fees' => 'decimal:2',
        'total_refunded' => 'decimal:2',
        'last_transaction_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class);
    }

    /**
     * The amount a seller may withdraw right now.
     */
    public function withdrawableAmount(): float
    {
        if ($this->status !== 'active') {
            return 0.0;
        }

        return round((float) $this->balance_available, 2);
    }
}
