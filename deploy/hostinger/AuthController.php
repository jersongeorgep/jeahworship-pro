<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Member\MemberRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly MemberRegistrationService $registration,
    ) {}

    /**
     * POST /api/v1/auth/register
     *
     * Delegates to the member onboarding flow so every app registration goes
     * through consent capture and OTP verification. The full session token is
     * only issued once both contact points are verified — use
     * POST /api/v1/members/verify to complete registration.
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

        $mobile = preg_replace('/\D+/', '', $data['mobile']) ?? '';

        if (strlen($mobile) === 12 && str_starts_with($mobile, '91')) {
            $mobile = substr($mobile, 2);
        }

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

        $member = $result['user'];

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
            'pending_token' => $member->createToken('member-pending', ['verify', 'resend'])->plainTextToken,
            'token_type' => 'Bearer',
            'access_token' => null,
        ], 201);
    }

    /**
     * POST /api/v1/auth/login (validates mobile when mode=mobile, email when mode=email)
     */
    public function login(Request $request)
    {
        $mode = strtolower((string) $request->input('mode', ''));
        $rawIdentifier = trim((string) (
            $request->input('login')
            ?? ($mode === 'mobile' ? $request->input('mobile') : $request->input('email'))
            ?? $request->input('email')
            ?? $request->input('mobile')
            ?? ''
        ));

        if ($mode === '') {
            $mode = str_contains($rawIdentifier, '@') ? 'email' : 'mobile';
        }

        if ($mode === 'mobile') {
            $request->validate([
                'password' => 'required|string',
            ]);

            $digits = preg_replace('/\D+/', '', $rawIdentifier) ?? '';
            if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
                $digits = substr($digits, 2);
            }

            if (! preg_match('/^\d{10}$/', $digits)) {
                throw ValidationException::withMessages([
                    'mobile' => ['Please enter a valid 10-digit mobile number.'],
                ]);
            }

            $user = User::where('mobile', $digits)
                ->orWhere('mobile', '+91'.$digits)
                ->orWhere('mobile', '91'.$digits)
                ->orWhere('mobile', $rawIdentifier)
                ->first();

            if (! $user || ! Hash::check($request->password, $user->password)) {
                throw ValidationException::withMessages([
                    'mobile' => ['Invalid mobile number or password.'],
                ]);
            }
        } else {
            $request->merge(['email' => $rawIdentifier]);
            $request->validate([
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            $user = User::where('email', $rawIdentifier)->first();

            if (! $user || ! Hash::check($request->password, $user->password)) {
                throw ValidationException::withMessages([
                    'email' => ['Invalid email address or password.'],
                ]);
            }
        }

        // App members may only sign in once both contact points are verified
        // and an administrator has not suspended the account.
        if ($user->registration_source === config('member.source', 'app')) {
            // The credentials are correct but onboarding is incomplete. Hand
            // back a short-lived token so the app can resume verification
            // instead of forcing the member to register again.
            if ($user->member_status === User::STATUS_PENDING) {
                $user->tokens()->where('name', 'member-pending')->delete();

                return response()->json([
                    'message' => 'Your account still needs verification. Verify your email address and mobile number to continue.',
                    'verification_required' => true,
                    'member' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'mobile' => $user->mobile,
                        'country_code' => $user->country_code,
                        'member_status' => $user->member_status,
                    ],
                    'pending_token' => $user->createToken('member-pending', ['verify', 'resend'])->plainTextToken,
                    'token_type' => 'Bearer',
                    'pending_verifications' => $user->pendingVerifications(),
                    'resend_cooldown_seconds' => 0,
                ], 403);
            }

            if ($user->member_status !== User::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'email' => [$this->memberStatusMessage($user)],
                ]);
            }

            if (! $user->is_active) {
                throw ValidationException::withMessages([
                    'email' => ['This account has been deactivated. Please contact support.'],
                ]);
            }
        }

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $token = $user->createToken('member-app', ['*'])->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ]);
    }

    /**
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Successfully logged out',
        ]);
    }

    /**
     * GET /api/v1/auth/me
     */
    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'mobile' => $user->mobile,
            'country_code' => $user->country_code,
            'member_status' => $user->member_status,
            'is_email_verified' => $user->isEmailVerified(),
            'is_mobile_verified' => $user->isMobileVerified(),
            'is_fully_verified' => $user->isFullyVerified(),
            'marketing_opt_in' => (bool) $user->marketing_opt_in,
            'created_at' => $user->created_at?->toIso8601String(),
            'last_login_at' => $user->last_login_at?->toIso8601String(),
        ]);
    }

    private function memberStatusMessage(User $user): string
    {
        return match ($user->member_status) {
            User::STATUS_PENDING => 'Please verify your email address and mobile number before signing in.',
            User::STATUS_DELETED => 'This account has been closed.',
            default => 'This account is not active. Please contact support.',
        };
    }
}
