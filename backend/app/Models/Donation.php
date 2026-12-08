<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Donation extends Model
{
    use HasFactory;

    protected $fillable = [
        'receipt_number',
        'user_id',
        'donor_name',
        'donor_email',
        'donor_phone',
        'purpose',
        'amount',
        'currency',
        'payment_method',
        'gateway',
        'gateway_order_id',
        'gateway_payment_id',
        'gateway_signature',
        'gateway_payload',
        'payment_reference',
        'status',
        'notes',
        'donated_at',
    ];

    protected $casts = [
        'amount' => 'float',
        'donated_at' => 'datetime',
        'gateway_payload' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function generateReceiptNumber(): string
    {
        $prefix = 'JW-RCP-' . now()->format('Ymd') . '-';

        do {
            $candidate = $prefix . strtoupper(Str::random(5));
        } while (self::where('receipt_number', $candidate)->exists());

        return $candidate;
    }
}
