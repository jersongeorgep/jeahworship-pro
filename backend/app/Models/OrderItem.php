<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'vendor_id',
        'quantity',
        'price',
        'product_variation_id',
        'product_name',
        'variation_name',
        'image',
        'unit_price',
        'line_total',
        'discount_amount',
        'buyer_fee_amount',
        'seller_fee_amount',
        'tax_amount',
        'seller_payout_amount',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'buyer_fee_amount' => 'decimal:2',
        'seller_fee_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'seller_payout_amount' => 'decimal:2',
        'quantity' => 'integer',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variation()
    {
        return $this->belongsTo(ProductVariation::class, 'product_variation_id');
    }

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }
}
