<?php

namespace App\Services\Marketplace;

use App\Exceptions\MarketplaceException;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seller onboarding.
 *
 * A member who wants to sell applies for a seller account. An administrator
 * approves or rejects the application; only approved sellers may publish
 * listings.
 */
class SellerService
{
    public function __construct(private readonly MarketplaceNotificationService $notifications) {}

    /**
     * Find an existing seller profile without auto-creating a blank pending row.
     */
    public function findProfile(User $user): ?SellerProfile
    {
        return SellerProfile::query()
            ->where('user_id', $user->getKey())
            ->first();
    }

    /**
     * The seller profile of a user, created empty when it does not exist yet.
     */
    public function profile(User $user): SellerProfile
    {
        return SellerProfile::query()->firstOrCreate(
            ['user_id' => $user->getKey()],
            ['status' => 'pending'],
        );
    }

    /**
     * The official Jeah Worship store, created on first use.
     *
     * The store owns its listings just like any seller, but never goes through
     * the onboarding review. The email is configurable so the same account can
     * be reused across environments.
     */
    public function platform(): SellerProfile
    {
        $profile = SellerProfile::query()->where('is_platform', true)->first();

        if ($profile) {
            return $profile;
        }

        $email = (string) config('marketplace.platform.email', 'store@jeahworship.com');
        $name = (string) config('marketplace.platform.name', 'Jeah Worship Official');

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make(Str::random(40)),
                'email_verified_at' => now(),
                'is_vendor' => true,
                'vendor_status' => 'approved',
            ],
        );

        $user->forceFill([
            'is_vendor' => true,
            'vendor_status' => 'approved',
        ])->save();

        return SellerProfile::query()->create([
            'user_id' => $user->getKey(),
            'is_platform' => true,
            'display_name' => $name,
            'business_name' => $name,
            'status' => 'approved',
            'approved_at' => now(),
        ]);
    }

    /**
     * Apply for a seller account.
     *
     * @param  array<string, mixed>  $data
     */
    public function apply(User $user, array $data): SellerProfile
    {
        $profile = $this->profile($user);

        if ($profile->status === 'approved' && ! empty($data)) {
            // An approved seller may still update the business details.
            $profile->update($this->attributes($data));

            return $profile->refresh();
        }

        $profile->update($this->attributes($data) + [
            'status' => 'pending',
            'rejection_reason' => null,
        ]);

        $user->forceFill([
            'is_vendor' => true,
            'vendor_status' => 'pending',
        ])->save();

        return $profile->refresh();
    }

    /**
     * Approve a seller application.
     */
    public function approve(SellerProfile $profile, User $admin): SellerProfile
    {
        $profile->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $admin->getKey(),
            'rejection_reason' => null,
        ]);

        $profile->user?->forceFill([
            'is_vendor' => true,
            'vendor_status' => 'approved',
        ])->save();

        $this->notifications->saleUpdated(
            $profile->user,
            'Your seller account was approved',
            'You can now publish listings in the marketplace.',
            ['seller_profile_id' => $profile->getKey()],
        );

        return $profile->refresh();
    }

    /**
     * Reject a seller application.
     */
    public function reject(SellerProfile $profile, User $admin, string $reason): SellerProfile
    {
        $profile->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'approved_at' => null,
            'approved_by' => $admin->getKey(),
        ]);

        $profile->user?->forceFill([
            'is_vendor' => true,
            'vendor_status' => 'rejected',
        ])->save();

        $this->notifications->saleUpdated(
            $profile->user,
            'Your seller account was rejected',
            "Your seller application was rejected: {$reason}",
            ['seller_profile_id' => $profile->getKey()],
        );

        return $profile->refresh();
    }

    /**
     * Suspend a seller.
     */
    public function suspend(SellerProfile $profile, User $admin, string $reason): SellerProfile
    {
        $profile->update([
            'status' => 'suspended',
            'rejection_reason' => $reason,
        ]);

        $profile->user?->forceFill(['vendor_status' => 'suspended'])->save();

        return $profile->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $attributes = [];

        foreach ([
            'display_name', 'business_name', 'bio', 'phone', 'gst_number', 'pan_number',
            'bank_account_name', 'bank_account_last4', 'bank_ifsc', 'upi_id',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                $attributes[$field] = $data[$field];
            }
        }

        if (isset($attributes['display_name']) && $attributes['display_name'] === '') {
            throw MarketplaceException::make('The display name may not be empty.');
        }

        return $attributes;
    }
}
