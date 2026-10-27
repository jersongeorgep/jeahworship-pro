<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Checkout extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference',
        'buyer_id',
        'subtotal',
        'discount_amount',
        'shipping_amount',
        'buyer_fee_amount',
        'tax_amount',
        'total_amount',
        'coupon_id',
        'coupon_code',
        'status',
        'payment_method',
        'payment_reference',
        'address_snapshot',
        'notes',
        'paid_at',
        'expires_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'shipping_amount' => 'decimal:2',
        'buyer_fee_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'address_snapshot' => 'array',
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function paymentTransactions()
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function couponRedemptions()
    {
        return $this->hasMany(CouponRedemption::class);
    }
}
