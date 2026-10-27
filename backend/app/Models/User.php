<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $guard_name = 'api';

    /**
     * Lifecycle of an app member.
     *
     * pending  -> registered, awaiting email/WhatsApp verification
     * active   -> both contact points verified, may use the app
     * inactive -> deactivated by an administrator
     * deleted  -> personal data erased under the right to erasure
     */
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_DELETED = 'deleted';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_DELETED,
    ];

    protected $fillable = [
        'name',
        'email',
        'email_verified_at',
        'mobile',
        'mobile_verified_at',
        'country_code',
        'password',
        'provider',
        'provider_id',
        'is_vendor',
        'vendor_status',
        'is_active',
        'registration_source',
        'member_status',
        'marketing_opt_in',
        'terms_version',
        'privacy_policy_version',
        'last_login_at',
        'last_login_ip',
        'deactivated_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'marketing_opt_in' => 'boolean',
        'email_verified_at' => 'datetime',
        'mobile_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'deactivated_at' => 'datetime',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    public function sendPasswordResetNotification($token)
    {
        $url = 'https://your-frontend-app/reset-password?token='.$token;
        $this->notify(new \App\Notifications\ResetPasswordNotification($url));
    }

    public function profile()
    {
        return $this->hasOne(UserProfile::class);
    }

    public function devices()
    {
        return $this->hasMany(UserDevice::class);
    }

    public function deviceTokens()
    {
        return $this->devices()->where('is_active', true)->pluck('device_token');
    }

    public function consents()
    {
        return $this->hasMany(MemberConsent::class);
    }

    public function verificationCodes()
    {
        return $this->hasMany(VerificationCode::class);
    }

    public function dataRequests()
    {
        return $this->hasMany(DataRequest::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(MemberAuditLog::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'vendor_id');
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function sellerProfile()
    {
        return $this->hasOne(SellerProfile::class);
    }

    public function walletAccount()
    {
        return $this->hasOne(WalletAccount::class);
    }

    public function payoutAccounts()
    {
        return $this->hasMany(PayoutAccount::class);
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function checkouts()
    {
        return $this->hasMany(Checkout::class, 'buyer_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function soldOrders()
    {
        return $this->hasMany(Order::class, 'seller_id');
    }

    public function isEmailVerified(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function isMobileVerified(): bool
    {
        return $this->mobile_verified_at !== null;
    }

    public function isFullyVerified(): bool
    {
        return $this->isEmailVerified() && $this->isMobileVerified();
    }

    /**
     * True when the member may sign in and use the app.
     */
    public function isActiveMember(): bool
    {
        return $this->member_status === self::STATUS_ACTIVE && (bool) $this->is_active;
    }

    /**
     * Which contact points are still outstanding.
     *
     * @return array<int, string>
     */
    public function pendingVerifications(): array
    {
        $pending = [];

        if (! $this->isEmailVerified()) {
            $pending[] = 'email';
        }

        if (! $this->isMobileVerified()) {
            $pending[] = 'mobile';
        }

        return $pending;
    }

    /**
     * A user counts as an app member when they registered through the mobile /
     * tablet app rather than the back office.
     */
    public function scopeMembers($query)
    {
        return $query->where('registration_source', config('member.source', 'app'));
    }
}
