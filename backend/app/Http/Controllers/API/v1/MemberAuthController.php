<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Member\ConsentService;
use App\Services\Member\MemberAuditService;
use App\Services\Member\MemberRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * App member onboarding.
 *
 *   register -> email OTP + WhatsApp OTP -> verify both -> active session.
 *
 * No full session token is issued before both contact points are verified, so
 * an unverified member cannot reach any protected endpoint (DPDP: we only
 * start processing once the member has been verified).
 */
class MemberAuthController extends Controller
{
    public function __construct(
        private readonly MemberRegistrationService $registration,
        private readonly ConsentService $consents,
        private readonly MemberAuditService $audit,
    ) {}

    /**
     * POST /api/v1/members/register
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'mobile' => 'required|string|max:20',
            'country_code' => 'nullable|string|max:8',
            'password' => 'required|string|min:8|confirmed',
            'consents' => 'required|array',
            'consents.terms_accepted' => 'required|boolean|accepted',
            'consents.privacy_accepted' => 'required|boolean|accepted',
            'consents.marketing_opt_in' => 'nullable|boolean',
            'consents.notifications_opt_in' => 'nullable|boolean',
        ]);

        $mobile = $this->normaliseMobile($data['mobile']);

        if (! preg_match('/^[6-9]\d{9}$/', $mobile)) {
            throw ValidationException::withMessages([
                'mobile' => 'Enter a valid 10 digit Indian mobile number.',
            ]);
        }

        $result = $this->registration->register([
            'name' => $data['name'],
            'email' => $data['email'],
            'mobile' => $mobile,
            'country_code' => $data['country_code'] ?? '+91',
            'password' => $data['password'],
        ], [
            'terms_accepted' => (bool) $data['consents']['terms_accepted'],
            'privacy_accepted' => (bool) $data['consents']['privacy_accepted'],
            'marketing_opt_in' => (bool) ($data['consents']['marketing_opt_in'] ?? false),
            'notifications_opt_in' => (bool) ($data['consents']['notifications_opt_in'] ?? false),
        ]);

        /** @var User $member */
        $member = $result['user'];

        // A restricted token lets the member complete verification without
        // granting access to any other endpoint.
        $pendingToken = $member->createToken('member-pending', ['verify', 'resend'])->plainTextToken;

        return response()->json([
            'message' => 'Registration successful. Verify your email address and mobile number to activate your account.',
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'mobile' => $member->mobile,
                'country_code' => $member->country_code,
                'member_status' => $member->member_status,
            ],
            'pending_token' => $pendingToken,
            'token_type' => 'Bearer',
            'verification' => [
                'email' => $this->channelState($result['email']),
                'mobile' => $this->channelState($result['mobile']),
            ],
            'resend_cooldown_seconds' => (int) config('member.otp.resend_cooldown_seconds', 60),
        ], 201);
    }

    /**
     * POST /api/v1/members/verify — verify one contact point.
     */
    public function verify(Request $request)
    {
        $data = $request->validate([
            'channel' => 'required|string|in:email,mobile',
            'code' => 'required|string|size:'.config('member.otp.length', 6),
        ]);

        $member = $this->pendingMember($request);

        $member = $this->registration->verify($member, $data['channel'], $data['code']);

        $active = $member->isFullyVerified();

        // Swap the restricted token for a full session token once both
        // contact points are verified.
        $accessToken = null;

        if ($active) {
            $member->tokens()->where('name', 'member-pending')->delete();
            $accessToken = $member->createToken('member-app', ['*'])->plainTextToken;
        }

        return response()->json([
            'message' => $active
                ? 'Account activated. You can now use the app.'
                : ucfirst($data['channel']).' verified. Verify your remaining contact point to activate your account.',
            'verified_channel' => $data['channel'],
            'is_fully_verified' => $active,
            'member_status' => $member->member_status,
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'pending_verifications' => $member->pendingVerifications(),
        ]);
    }

    /**
     * POST /api/v1/members/resend — send a fresh code.
     */
    public function resend(Request $request)
    {
        $data = $request->validate([
            'channel' => 'required|string|in:email,mobile',
        ]);

        $member = $this->pendingMember($request);

        $result = $this->registration->resend($member, $data['channel']);

        return response()->json([
            'message' => 'A new verification code has been sent.',
            'verification' => [
                $data['channel'] => $this->channelState($result),
            ],
            'resend_cooldown_seconds' => (int) config('member.otp.resend_cooldown_seconds', 60),
        ]);
    }

    /**
     * POST /api/v1/members/logout — revoke the current Sanctum token.
     */
    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Signed out successfully.',
        ]);
    }

    /**
     * GET /api/v1/members/status — what still needs verifying.
     */
    public function status(Request $request)
    {
        $member = $this->pendingMember($request);

        return response()->json([
            'member_status' => $member->member_status,
            'is_email_verified' => $member->isEmailVerified(),
            'is_mobile_verified' => $member->isMobileVerified(),
            'is_fully_verified' => $member->isFullyVerified(),
            'pending_verifications' => $member->pendingVerifications(),
        ]);
    }

    /**
     * The member behind the request, ensuring they are still mid-onboarding.
     */
    private function pendingMember(Request $request): User
    {
        $member = $request->user();

        if (! $member instanceof User) {
            throw ValidationException::withMessages([
                'auth' => 'Your registration session has expired. Please register again.',
            ]);
        }

        if (! $this->canVerify($request)) {
            throw ValidationException::withMessages([
                'auth' => 'This session cannot be used for verification. Please register again.',
            ]);
        }

        return $member;
    }

    /**
     * Only the short-lived registration token may drive verification.
     */
    private function canVerify(Request $request): bool
    {
        $token = $request->user()?->currentAccessToken();

        return $token !== null && $token->can('verify');
    }

    /**
     * @param  array<string, mixed>  $channel
     * @return array<string, mixed>
     */
    private function channelState(array $channel): array
    {
        return [
            'channel' => $channel['channel'] ?? null,
            'sent' => true,
            'expires_at' => isset($channel['expires_at']) && $channel['expires_at'] instanceof \DateTimeInterface
                ? \Illuminate\Support\Carbon::instance($channel['expires_at'])->toIso8601String()
                : null,
        ];
    }

    private function normaliseMobile(string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', $mobile) ?? '';

        // Drop a leading country code so 91XXXXXXXXXX becomes XXXXXXXXXX.
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }
}
