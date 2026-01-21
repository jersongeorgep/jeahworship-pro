<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'mobile',
        'password',
        'provider',       // for social login provider name e.g. google/facebook
        'provider_id',    // provider's id
        'is_vendor',
        'vendor_status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // JWTSubject methods
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        // you can add role info here if you want
        return [];
    }

    public function sendPasswordResetNotification($token) {
        $url = 'https://your-frontend-app/reset-password?token=' . $token; // React Native App / Web App
        $this->notify(new \App\Notifications\ResetPasswordNotification($url));
    }
    public function profile() {
        return $this->hasOne(UserProfile::class);
    }
}
