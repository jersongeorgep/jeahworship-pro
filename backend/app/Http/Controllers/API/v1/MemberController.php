<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use App\Models\DataRequest;
use App\Models\MemberConsent;
use App\Models\User;
use App\Services\Member\ConsentService;
use App\Services\Member\DataRightsService;
use App\Services\Member\MemberAuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Member self-service endpoints.
 *
 * These are the data principal rights the app must offer (DPDP Act 2023):
 *   S.11 access   -> GET  /members/data-export
 *   S.12 correction-> PUT  /members/profile
 *   S.12 erasure  -> POST /members/erasure-request
 *   S.13 grievance-> POST /members/grievance
 *   S.6  consent   -> POST /members/consents/{purpose}/withdraw
 */
class MemberController extends Controller
{
    public function __construct(
        private readonly ConsentService $consents,
        private readonly DataRightsService $rights,
        private readonly MemberAuditService $audit,
    ) {}

    /**
     * GET /api/v1/members/me
     */
    public function me(Request $request)
    {
        $member = $this->member($request);

        return response()->json([
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'mobile' => $member->mobile,
                'country_code' => $member->country_code,
                'member_status' => $member->member_status,
                'is_email_verified' => $member->isEmailVerified(),
                'is_mobile_verified' => $member->isMobileVerified(),
                'marketing_opt_in' => (bool) $member->marketing_opt_in,
                'created_at' => $member->created_at?->toIso8601String(),
                'last_login_at' => $member->last_login_at?->toIso8601String(),
            ],
            'profile' => $member->profile ? [
                'church_name' => $member->profile->church_name,
                'place' => $member->profile->place,
                'minister' => $member->profile->minister,
                'center' => $member->profile->center,
                'local' => $member->profile->local,
                'dob' => $member->profile->dob,
                'gender' => $member->profile->gender,
                'profile_completed' => (bool) $member->profile->profile_completed,
            ] : null,
            'pending_verifications' => $member->pendingVerifications(),
        ]);
    }

    /**
     * PUT /api/v1/members/profile — correct the member's own details.
     */
    public function updateProfile(Request $request)
    {
        $member = $this->member($request);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|max:255|unique:users,email,'.$member->id,
            'mobile' => 'sometimes|required|string|max:20',
            'country_code' => 'sometimes|nullable|string|max:8',
        ]);

        if (isset($data['mobile'])) {
            $digits = preg_replace('/\D+/', '', $data['mobile']) ?? '';

            if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
                $digits = substr($digits, 2);
            }

            if (! preg_match('/^[6-9]\d{9}$/', $digits)) {
                throw ValidationException::withMessages([
                    'mobile' => 'Enter a valid 10 digit Indian mobile number.',
                ]);
            }

            $data['mobile'] = $digits;
        }

        $changes = array_filter($data, fn ($value) => $value !== null && $value !== '');

        if ($changes === []) {
            throw ValidationException::withMessages([
                'profile' => 'No changes were submitted.',
            ]);
        }

        $correction = $this->rights->applyCorrection($member, $changes, $member);

        // A new contact point must be verified again before it can be used.
        $member->refresh();

        if (isset($changes['email']) || isset($changes['mobile'])) {
            $member->forceFill([
                'email_verified_at' => isset($changes['email']) ? null : $member->email_verified_at,
                'mobile_verified_at' => isset($changes['mobile']) ? null : $member->mobile_verified_at,
            ])->save();

            $this->audit->log('profile_updated', $member->refresh(), $member, 'Member updated their own details.', [
                'fields' => array_keys($changes),
                'data_request_id' => $correction->id,
            ]);
        }

        return response()->json([
            'message' => 'Your details have been updated.',
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'mobile' => $member->mobile,
                'country_code' => $member->country_code,
                'member_status' => $member->member_status,
            ],
            'pending_verifications' => $member->pendingVerifications(),
        ]);
    }

    /**
     * GET /api/v1/members/consents
     */
    public function consents(Request $request)
    {
        $member = $this->member($request);

        return response()->json([
            'consents' => $this->consents->summary($member),
            'policies' => [
                'terms' => [
                    'version' => config('member.legal.terms_version'),
                    'url' => config('member.legal.terms_url'),
                ],
                'privacy' => [
                    'version' => config('member.legal.privacy_version'),
                    'url' => config('member.legal.privacy_url'),
                ],
            ],
        ]);
    }

    /**
     * POST /api/v1/members/consents/{purpose}/withdraw
     */
    public function withdrawConsent(Request $request, string $purpose)
    {
        $member = $this->member($request);

        if (! in_array($purpose, MemberConsent::PURPOSES, true)) {
            throw ValidationException::withMessages(['purpose' => 'Unknown consent purpose.']);
        }

        if (in_array($purpose, (array) config('member.legal.mandatory_purposes', []), true)) {
            throw ValidationException::withMessages([
                'purpose' => 'This consent is required for your account to work and cannot be withdrawn.',
            ]);
        }

        $this->consents->withdraw($member, $purpose, $member);

        if ($purpose === 'marketing') {
            $member->forceFill(['marketing_opt_in' => false])->save();
        }

        $this->rights->open(
            $member,
            DataRequest::TYPE_CONSENT_WITHDRAWAL,
            'Consent withdrawn by the member from the app.',
            ['purpose' => $purpose]
        )->forceFill([
            'status' => DataRequest::STATUS_COMPLETED,
            'resolved_at' => now(),
            'handled_by' => $member->getKey(),
            'response' => 'Consent withdrawn immediately.',
        ])->save();

        return response()->json([
            'message' => 'Your consent has been withdrawn.',
            'consents' => $this->consents->summary($member->refresh()),
        ]);
    }

    /**
     * GET /api/v1/members/data-export — right to access (S.11).
     */
    public function dataExport(Request $request)
    {
        $member = $this->member($request);

        $export = $this->rights->export($member);

        $this->rights->open(
            $member,
            DataRequest::TYPE_ACCESS,
            'Member downloaded a copy of their personal data.',
            ['exported_at' => $export['generated_at']]
        )->forceFill([
            'status' => DataRequest::STATUS_COMPLETED,
            'resolved_at' => now(),
            'handled_by' => $member->getKey(),
            'response' => 'Data summary generated and shown to the member.',
        ])->save();

        return response()->json([
            'message' => 'Here is a copy of the personal data we hold about you.',
            'data' => $export,
        ]);
    }

    /**
     * POST /api/v1/members/erasure-request — right to erasure (S.12).
     */
    public function erasureRequest(Request $request)
    {
        $member = $this->member($request);

        $data = $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $this->rights->erase($member, $member, $data['reason'] ?? 'Member requested erasure from the app.');

        return response()->json([
            'message' => 'Your personal data has been erased and your account closed.',
        ]);
    }

    /**
     * POST /api/v1/members/grievance — right to grievance redressal (S.13).
     */
    public function grievance(Request $request)
    {
        $member = $this->member($request);

        $data = $request->validate([
            'subject' => 'required|string|max:150',
            'details' => 'required|string|max:2000',
        ]);

        $grievance = $this->rights->open($member, DataRequest::TYPE_GRIEVANCE, $data['details'], [
            'subject' => $data['subject'],
        ]);

        return response()->json([
            'message' => 'Your grievance has been recorded and will be addressed by our Grievance Officer.',
            'request' => [
                'id' => $grievance->id,
                'type' => $grievance->type,
                'status' => $grievance->status,
                'requested_at' => $grievance->requested_at?->toIso8601String(),
            ],
            'grievance_officer' => [
                'name' => config('member.grievance.name'),
                'email' => config('member.grievance.email'),
                'timing' => config('member.grievance.timing'),
            ],
        ], 201);
    }

    /**
     * GET /api/v1/members/data-requests — the member's own request history.
     */
    public function dataRequests(Request $request)
    {
        $member = $this->member($request);

        return response()->json([
            'data' => $member->dataRequests()
                ->latest('id')
                ->get()
                ->map(fn (DataRequest $dataRequest) => [
                    'id' => $dataRequest->id,
                    'type' => $dataRequest->type,
                    'status' => $dataRequest->status,
                    'details' => $dataRequest->details,
                    'response' => $dataRequest->response,
                    'requested_at' => $dataRequest->requested_at?->toIso8601String(),
                    'resolved_at' => $dataRequest->resolved_at?->toIso8601String(),
                ])->all(),
        ]);
    }

    private function member(Request $request): User
    {
        $member = $request->user();

        if (! $member instanceof User) {
            throw ValidationException::withMessages(['auth' => 'Please sign in again.']);
        }

        return $member;
    }
}
