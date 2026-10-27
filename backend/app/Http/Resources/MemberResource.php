<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes a member row for the admin panel.
 *
 * Keeps the contact points, verification state and consent snapshot in one
 * place so the list and the detail screen stay consistent.
 */
class MemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'mobile' => $this->mobile($user),
            'country_code' => $user->country_code,
            'member_status' => $user->member_status,
            'is_active' => (bool) $user->is_active,
            'registration_source' => $user->registration_source,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'mobile_verified_at' => $user->mobile_verified_at?->toIso8601String(),
            'is_email_verified' => $user->isEmailVerified(),
            'is_mobile_verified' => $user->isMobileVerified(),
            'is_fully_verified' => $user->isFullyVerified(),
            'pending_verifications' => $user->pendingVerifications(),
            'marketing_opt_in' => (bool) $user->marketing_opt_in,
            'terms_version' => $user->terms_version,
            'privacy_policy_version' => $user->privacy_policy_version,
            'roles' => $this->whenLoaded('roles', fn () => $user->roles->map(fn ($role) => [
                'id' => $role->id,
                'name' => $role->name,
            ])->values()->all(), []),
            'profile' => $this->whenLoaded('profile', fn () => $user->profile ? [
                'church_name' => $user->profile->church_name,
                'place' => $user->profile->place,
                'minister' => $user->profile->minister,
                'center' => $user->profile->center,
                'local' => $user->profile->local,
                'profile_completed' => (bool) $user->profile->profile_completed,
            ] : null, null),
            'created_at' => $user->created_at?->toIso8601String(),
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'last_login_ip' => $user->last_login_ip,
            'deactivated_at' => $user->deactivated_at?->toIso8601String(),
        ];
    }

    /**
     * Staff can see the full number, but the panel supports masking it for
     * shared screens.
     */
    private function mobile(User $user): ?string
    {
        if (! $user->mobile) {
            return null;
        }

        if (! config('member.security.mask_mobile', false)) {
            return $user->mobile;
        }

        $mobile = (string) $user->mobile;

        if (strlen($mobile) <= 4) {
            return str_repeat('*', strlen($mobile));
        }

        return str_repeat('*', strlen($mobile) - 4).substr($mobile, -4);
    }
}
