<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SellerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'is_platform',
        'display_name',
        'business_name',
        'bio',
        'phone',
        'gst_number',
        'pan_number',
        'status',
        'approved_at',
        'approved_by',
        'rejection_reason',
        'bank_account_name',
        'bank_account_last4',
        'bank_ifsc',
        'upi_id',
        'total_listings',
        'total_sold',
        'rating_average',
    ];

    protected $casts = [
        'is_platform' => 'boolean',
        'approved_at' => 'datetime',
        'total_listings' => 'integer',
        'total_sold' => 'integer',
        'rating_average' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Whether the seller is allowed to publish and sell.
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Whether this profile belongs to the Jeah Worship store itself.
     */
    public function isPlatform(): bool
    {
        return (bool) $this->is_platform;
    }
}
