<?php

namespace App\Services\Member;

use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Handles the app member onboarding workflow:
 *   register -> collect mandatory consents -> issue email + WhatsApp OTPs ->
 *   verify both -> activate.
 *
 * No session token is issued until both contact points are verified, so an
 * unverified member cannot access the app.
 */
class MemberRegistrationService
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly ConsentService $consents,
        private readonly MemberAuditService $audit,
    ) {}

    /**
     * Create a pending member and dispatch the two verification codes.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, bool>  $consents
     * @return array{user: User, email: array<string, mixed>, mobile: array<string, mixed>}
     */
    public function register(array $data, array $consents): array
    {
        return DB::transaction(function () use ($data, $consents) {
            $email = strtolower(trim($data['email']));
            $mobile = $this->normaliseMobile($data['mobile']);
            $countryCode = $data['country_code'] ?? '+91';

            if (User::query()->where('email', $email)->exists()) {
                throw ValidationException::withMessages(['email' => 'This email address is already registered.']);
            }

            if (User::query()->where('mobile', $mobile)->exists()) {
                throw ValidationException::withMessages(['mobile' => 'This mobile number is already registered.']);
            }

            $user = User::create([
                'name' => trim($data['name'] ?? ''),
                'email' => $email,
                'mobile' => $mobile,
                'country_code' => $countryCode,
                'password' => Hash::make($data['password']),
                'is_active' => true,
                'registration_source' => config('member.source', 'app'),
                'member_status' => User::STATUS_PENDING,
                'marketing_opt_in' => (bool) ($consents['marketing_opt_in'] ?? false),
                'terms_version' => $consents['terms_accepted'] ?? false ? config('member.legal.terms_version') : null,
                'privacy_policy_version' => config('member.legal.privacy_version'),
            ]);

            $user->syncRoles([config('member.role', 'member')]);

            $this->consents->recordInitialConsents($user, $consents);

            $emailCode = $this->otp->issue($email, 'email', VerificationCode::PURPOSE_REGISTRATION, $user);
            $mobileCode = $this->otp->issue($mobile, (string) config('member.otp.mobile_channel', 'whatsapp'), VerificationCode::PURPOSE_REGISTRATION, $user);

            $this->audit->log('registered', $user, null, 'Member registered and awaiting verification.', [
                'email' => $email,
                'mobile' => $mobile,
            ]);

            return ['user' => $user, 'email' => $emailCode, 'mobile' => $mobileCode];
        });
    }

    /**
     * Verify one of the member's contact points.
     */
    public function verify(User $user, string $channel, string $code): User
    {
        if (! in_array($channel, ['email', 'mobile'], true)) {
            throw ValidationException::withMessages(['channel' => 'Verification channel must be email or mobile.']);
        }

        if ($channel === 'email') {
            if ($user->isEmailVerified()) {
                throw ValidationException::withMessages(['code' => 'Your email address is already verified.']);
            }

            $this->otp->verify((string) $user->email, 'email', $code);
            $user->forceFill(['email_verified_at' => now()])->save();
            $this->audit->log('verified', $user, null, 'Email address verified.', ['channel' => 'email']);
        } else {
            if ($user->isMobileVerified()) {
                throw ValidationException::withMessages(['code' => 'Your mobile number is already verified.']);
            }

            $this->otp->verify((string) $user->mobile, (string) config('member.otp.mobile_channel', 'whatsapp'), $code);
            $user->forceFill(['mobile_verified_at' => now()])->save();
            $this->audit->log('verified', $user, null, 'Mobile number verified.', ['channel' => 'mobile']);
        }

        if ($user->fresh()->isFullyVerified()) {
            $this->activate($user, 'Both email and mobile verified.');
        }

        return $user->refresh();
    }

    /**
     * Mark a contact point as verified by an administrator.
     *
     * Used when a member cannot receive the code (no WhatsApp access, typo in
     * the number that was corrected, staff-assisted onboarding). The action is
     * always attributed to the admin in the audit trail.
     */
    public function verifyManually(User $user, string $channel, ?User $actor = null): User
    {
        if (! in_array($channel, ['email', 'mobile'], true)) {
            throw ValidationException::withMessages(['channel' => 'Verification channel must be email or mobile.']);
        }

        $column = $channel === 'email' ? 'email_verified_at' : 'mobile_verified_at';

        if ($user->{$column} !== null) {
            throw ValidationException::withMessages([
                'channel' => ucfirst($channel).' is already verified for this member.',
            ]);
        }

        $user->forceFill([$column => now()])->save();
        $this->audit->log('verified', $user, $actor, ucfirst($channel).' marked as verified by an administrator.', [
            'channel' => $channel,
            'method' => 'admin_override',
        ]);

        if ($user->fresh()->isFullyVerified() && $user->member_status === User::STATUS_PENDING) {
            $this->activate($user->fresh(), 'Both contact points verified by an administrator.');
        }

        return $user->refresh();
    }

    /**
     * Undo an administrator verification.
     */
    public function revokeVerification(User $user, string $channel, ?User $actor = null): User
    {
        if (! in_array($channel, ['email', 'mobile'], true)) {
            throw ValidationException::withMessages(['channel' => 'Verification channel must be email or mobile.']);
        }

        $column = $channel === 'email' ? 'email_verified_at' : 'mobile_verified_at';

        if ($user->{$column} === null) {
            throw ValidationException::withMessages([
                'channel' => ucfirst($channel).' is not verified for this member.',
            ]);
        }

        $user->forceFill([$column => null])->save();
        $this->audit->log('verification_revoked', $user, $actor, ucfirst($channel).' verification revoked by an administrator.', [
            'channel' => $channel,
        ]);

        // A member without both contact points verified can no longer stay active.
        if ($user->member_status === User::STATUS_ACTIVE) {
            $user->forceFill([
                'member_status' => User::STATUS_PENDING,
                'is_active' => false,
            ])->save();

            $user->tokens()->delete();

            $this->audit->log('deactivated', $user, $actor, 'Account returned to pending because a verification was revoked.');
        }

        return $user->refresh();
    }

    public function resend(User $user, string $channel, bool $force = false): array
    {
        if ($channel === 'email') {
            return $this->otp->issue((string) $user->email, 'email', VerificationCode::PURPOSE_REGISTRATION, $user, [], $force);
        }

        return $this->otp->issue((string) $user->mobile, (string) config('member.otp.mobile_channel', 'whatsapp'), VerificationCode::PURPOSE_REGISTRATION, $user, [], $force);
    }

    public function activate(User $user, string $reason = ''): User
    {
        if (! $user->isFullyVerified()) {
            throw ValidationException::withMessages([
                'account' => 'The email address and mobile number must both be verified before activation.',
            ]);
        }

        $user->forceFill([
            'member_status' => User::STATUS_ACTIVE,
            'is_active' => true,
            'deactivated_at' => null,
        ])->save();

        $this->audit->log('activated', $user, null, $reason ?: 'Member account activated.');

        return $user;
    }

    public function deactivate(User $user, ?User $actor = null, string $reason = ''): User
    {
        $user->forceFill([
            'member_status' => User::STATUS_INACTIVE,
            'is_active' => false,
            'deactivated_at' => now(),
        ])->save();

        $user->tokens()->delete();

        $this->audit->log('deactivated', $user, $actor, $reason ?: 'Member account deactivated.');

        return $user;
    }

    public function normaliseMobile(string $mobile): string
    {
        return preg_replace('/\D+/', '', $mobile) ?? $mobile;
    }
}
