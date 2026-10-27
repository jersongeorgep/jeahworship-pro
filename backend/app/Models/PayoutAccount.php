<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayoutAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'account_holder_name',
        'bank_name',
        'account_number_encrypted',
        'account_number_last4',
        'ifsc',
        'upi_id',
        'is_primary',
        'is_verified',
        'verified_at',
        'verified_by',
        'status',
        'rejection_reason',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class);
    }
}
