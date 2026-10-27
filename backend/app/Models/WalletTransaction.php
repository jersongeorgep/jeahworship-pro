<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    use HasFactory;

    /** The ledger is append only, it never records an updated_at. */
    const UPDATED_AT = null;

    protected $fillable = [
        'wallet_account_id',
        'user_id',
        'type',
        'direction',
        'bucket',
        'amount',
        'currency',
        'reference_type',
        'reference_id',
        'description',
        'meta',
        'balance_available_after',
        'balance_pending_after',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_available_after' => 'decimal:2',
        'balance_pending_after' => 'decimal:2',
        'meta' => 'array',
    ];

    public function walletAccount()
    {
        return $this->belongsTo(WalletAccount::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
