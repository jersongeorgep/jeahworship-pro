<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberConsent extends Model
{
    use HasFactory;

    public const PURPOSES = [
        'account_creation',
        'terms_of_service',
        'privacy_policy',
        'marketing',
        'notifications',
    ];

    protected $fillable = [
        'user_id',
        'purpose',
        'policy_type',
        'policy_version',
        'language',
        'granted',
        'granted_at',
        'withdrawn_at',
        'method',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'granted' => 'boolean',
        'granted_at' => 'datetime',
        'withdrawn_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->granted && $this->withdrawn_at === null;
    }
}
