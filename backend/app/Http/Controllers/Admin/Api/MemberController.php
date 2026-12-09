<?php

namespace App\Http\Controllers\Admin\Api;

use App\Contracts\Repositories\MemberRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Resources\MemberResource;
use App\Models\DataRequest;
use App\Models\MemberAuditLog;
use App\Models\User;
use App\Services\Member\ConsentService;
use App\Services\Member\DataRightsService;
use App\Services\Member\MemberAuditService;
use App\Services\Member\MemberRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function __construct(
        private readonly MemberRepositoryInterface $members,
        private readonly MemberRegistrationService $registration,
        private readonly ConsentService $consents,
        private readonly DataRightsService $rights,
        private readonly MemberAuditService $audit,
    ) {}

    /**
     * GET /admin/v1/members — paginated member list with admin filters.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:'.implode(',', User::STATUSES),
            'verification' => 'nullable|string|in:email_verified,email_unverified,mobile_verified,mobile_unverified,fully_verified',
            'marketing_opt_in' => 'nullable|boolean',
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'sort' => 'nullable|string|in:id,name,email,created_at,last_login_at',
            'direction' => 'nullable|string|in:asc,desc',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $paginator = $this->members->paginateMembers(
            $filters,
            (int) ($filters['per_page'] ?? config('admin.per_page.default', 15))
        );

        // Transform rows through the resource while keeping the flat pagination
        // envelope the rest of the admin panel expects.
        $paginator->setCollection(
            collect(MemberResource::collection($paginator->getCollection())->resolve($request))
        );

        return response()->json($paginator);
    }

    /**
     * GET /admin/v1/members/stats — counters and chart series for monitoring.
     */
    public function stats(Request $request)
    {
        $days = (int) $request->integer('days', 30);

        return response()->json([
            'totals' => $this->members->stats(),
            'funnel' => $this->members->verificationFunnel(),
            'status_breakdown' => $this->members->statusBreakdown(),
            'registrations' => $this->members->registrationsTrend(min(90, max(7, $days))),
            'growth' => $this->members->monthlyGrowth(12),
            'open_requests' => DataRequest::query()
                ->whereIn('status', [DataRequest::STATUS_PENDING, DataRequest::STATUS_IN_PROGRESS])
                ->count(),
        ]);
    }

    /**
     * GET /admin/v1/members/config — policy versions and grievance details.
     */
    public function config(Request $request)
    {
        return response()->json([
            'legal' => [
                'terms_version' => config('member.legal.terms_version'),
                'privacy_version' => config('member.legal.privacy_version'),
                'marketing_version' => config('member.legal.marketing_version'),
                'terms_url' => config('member.legal.terms_url'),
                'privacy_url' => config('member.legal.privacy_url'),
            ],
            'mandatory_purposes' => (array) config('member.legal.mandatory_purposes', []),
            'optional_purposes' => (array) config('member.legal.optional_purposes', []),
            'retention' => (array) config('member.retention', []),
            'grievance_officer' => [
                'name' => config('member.grievance.name'),
                'email' => config('member.grievance.email'),
                'phone' => config('member.grievance.phone'),
                'address' => config('member.grievance.address'),
                'timing' => config('member.grievance.timing'),
                'response_days' => (int) config('member.grievance.response_days', 30),
            ],
            'otp' => [
                'length' => (int) config('member.otp.length', 6),
                'ttl_minutes' => (int) config('member.otp.ttl_minutes', 10),
                'resend_cooldown_seconds' => (int) config('member.otp.resend_cooldown_seconds', 60),
                'mobile_channel' => config('member.otp.mobile_channel'),
            ],
        ]);
    }

    /**
     * GET /admin/v1/members/{id} — full member record.
     */
    public function show(Request $request, int $id)
    {
        $member = $this->members->findMember($id);

        return response()->json([
            'member' => (new MemberResource($member))->resolve($request),
            'consents' => $this->consents->summary($member),
            'audit_logs' => $this->auditTrail($member),
            'data_requests' => $this->requestsFor($member),
            'devices' => $member->devices()->get(['id', 'device_type', 'device_id', 'is_active', 'last_used_at', 'created_at'])->map(fn ($device) => [
                'id' => $device->id,
                'platform' => $device->device_type ?? 'unknown',
                'device_name' => $device->device_id ?? ucfirst((string) ($device->device_type ?? 'Device')),
                'is_active' => (bool) $device->is_active,
                'last_seen_at' => $device->last_used_at?->toIso8601String(),
                'created_at' => $device->created_at?->toIso8601String(),
            ])->all(),
            'pending_verifications' => $member->pendingVerifications(),
        ]);
    }

    /**
     * PUT /admin/v1/members/{id} — correct the member's details.
     */
    public function update(Request $request, int $id)
    {
        $member = $this->members->findMember($id);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|max:255|unique:users,email,'.$member->id,
            'mobile' => 'sometimes|nullable|string|max:30',
            'country_code' => 'sometimes|nullable|string|max:8',
            'marketing_opt_in' => 'sometimes|boolean',
        ]);

        $before = $member->only(array_keys($data));

        DB::transaction(function () use ($member, $data) {
            $member->fill($data)->save();
        });

        $this->audit->log('updated', $member, $request->user(), 'Member details updated by an administrator.', [
            'before' => $before,
            'after' => $member->refresh()->only(array_keys($data)),
        ]);

        return response()->json([
            'message' => 'Member updated successfully.',
            'member' => (new MemberResource($member->refresh()))->resolve($request),
        ]);
    }

    /**
     * POST /admin/v1/members/{id}/verify — mark a contact point as verified.
     */
    public function verify(Request $request, int $id)
    {
        $member = $this->members->findMember($id);

        $data = $request->validate([
            'channel' => 'required|string|in:email,mobile',
            'reason' => 'nullable|string|max:255',
        ]);

        $member = $this->registration->verifyManually($member, $data['channel'], $request->user());

        return response()->json([
            'message' => ucfirst($data['channel']).' marked as verified.',
            'member' => (new MemberResource($member))->resolve($request),
        ]);
    }

    /**
     * POST /admin/v1/members/{id}/revoke-verification — undo an admin verification.
     */
    public function revokeVerification(Request $request, int $id)
    {
        $member = $this->members->findMember($id);

        $data = $request->validate([
            'channel' => 'required|string|in:email,mobile',
            'reason' => 'nullable|string|max:255',
        ]);

        $member = $this->registration->revokeVerification($member, $data['channel'], $request->user());

        return response()->json([
            'message' => ucfirst($data['channel']).' verification revoked.',
            'member' => (new MemberResource($member))->resolve($request),
        ]);
    }

    /**
     * POST /admin/v1/members/{id}/activate — activate a verified member.
     */
    public function activate(Request $request, int $id)
    {
        $member = $this->members->findMember($id);

        $data = $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        try {
            $member = $this->registration->activate($member, $data['reason'] ?? 'Activated by an administrator.');
        } catch (ValidationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'message' => 'Member activated successfully.',
            'member' => (new MemberResource($member))->resolve($request),
        ]);
    }

    /**
     * POST /admin/v1/members/{id}/deactivate — suspend a member's access.
     */
    public function deactivate(Request $request, int $id)
    {
        $member = $this->members->findMember($id);

        $data = $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        if ($member->id === $request->user()->id) {
            throw ValidationException::withMessages([
                'reason' => 'You cannot deactivate your own account.',
            ]);
        }

        $member = $this->registration->deactivate($member, $request->user(), $data['reason']);

        return response()->json([
            'message' => 'Member deactivated successfully.',
            'member' => (new MemberResource($member))->resolve($request),
        ]);
    }

    /**
     * POST /admin/v1/members/{id}/resend-otp — re-send a verification code.
     */
    public function resendOtp(Request $request, int $id)
    {
        $member = $this->members->findMember($id);

        $data = $request->validate([
            'channel' => 'required|string|in:email,mobile',
        ]);

        $result = $this->registration->resend($member, $data['channel'], true);

        $this->audit->log('otp_resent', $member, $request->user(), 'Verification code re-sent by an administrator.', [
            'channel' => $data['channel'],
        ]);

        return response()->json([
            'message' => 'A new verification code has been sent.',
            'channel' => $result['channel'],
            'destination' => $data['channel'] === 'email' ? $member->email : $member->mobile,
            'expires_at' => $result['expires_at']?->toIso8601String(),
        ]);
    }

    /**
     * POST /admin/v1/members/{id}/consents/{purpose}/withdraw
     *
     * Withdraw a consent on the member's behalf (for example when the member
     * asks to stop receiving marketing by phone instead of in the app).
     */
    public function withdrawConsent(Request $request, int $id, string $purpose)
    {
        $member = $this->members->findMember($id);

        if (! in_array($purpose, \App\Models\MemberConsent::PURPOSES, true)) {
            throw ValidationException::withMessages(['purpose' => 'Unknown consent purpose.']);
        }

        if (in_array($purpose, (array) config('member.legal.mandatory_purposes', []), true)) {
            throw ValidationException::withMessages([
                'purpose' => 'This consent is required for the account to operate and cannot be withdrawn.',
            ]);
        }

        $this->consents->withdraw($member, $purpose, $request->user());

        if ($purpose === 'marketing') {
            $member->forceFill(['marketing_opt_in' => false])->save();
        }

        return response()->json([
            'message' => 'Consent withdrawn.',
            'consents' => $this->consents->summary($member->refresh()),
        ]);
    }

    /**
     * GET /admin/v1/members/{id}/audit-logs
     */
    public function auditLogs(Request $request, int $id)
    {
        $member = $this->members->findMember($id);

        return response()->json([
            'data' => $this->auditTrail($member),
        ]);
    }

    /**
     * DELETE /admin/v1/members/{id} — erase the member's personal data.
     */
    public function destroy(Request $request, int $id)
    {
        $member = $this->members->findMember($id);

        $data = $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        if ($member->id === $request->user()->id) {
            throw ValidationException::withMessages([
                'reason' => 'You cannot erase your own account.',
            ]);
        }

        $this->rights->erase($member, $request->user(), $data['reason']);

        return response()->json([
            'message' => 'Personal data erased and the account anonymised.',
        ]);
    }

    /**
     * GET /admin/v1/members/export — CSV extract of the filtered list.
     */
    public function export(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:'.implode(',', User::STATUSES),
            'verification' => 'nullable|string|in:email_verified,email_unverified,mobile_verified,mobile_unverified,fully_verified',
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $rows = $this->members->paginateMembers($filters, 500)->getCollection();

        $this->audit->log('exported', null, $request->user(), 'Member list exported.', [
            'rows' => $rows->count(),
            'filters' => $filters,
        ]);

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, [
            'id', 'name', 'email', 'mobile', 'country_code', 'member_status',
            'email_verified_at', 'mobile_verified_at', 'marketing_opt_in',
            'terms_version', 'privacy_policy_version', 'created_at', 'last_login_at',
        ]);

        foreach ($rows as $row) {
            fputcsv($handle, [
                $row->id,
                $row->name,
                $row->email,
                $row->mobile,
                $row->country_code,
                $row->member_status,
                $row->email_verified_at?->toIso8601String(),
                $row->mobile_verified_at?->toIso8601String(),
                $row->marketing_opt_in ? 'yes' : 'no',
                $row->terms_version,
                $row->privacy_policy_version,
                $row->created_at?->toIso8601String(),
                $row->last_login_at?->toIso8601String(),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="members-'.now()->format('Y-m-d').'.csv"',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function auditTrail(User $member): array
    {
        return MemberAuditLog::query()
            ->where('user_id', $member->id)
            ->with('actor:id,name')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (MemberAuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'description' => $log->description,
                'actor' => $log->actor?->name,
                'meta' => $log->meta,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at?->toIso8601String(),
            ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function requestsFor(User $member): array
    {
        return $member->dataRequests()
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (DataRequest $request) => [
                'id' => $request->id,
                'type' => $request->type,
                'status' => $request->status,
                'details' => $request->details,
                'response' => $request->response,
                'requested_at' => $request->requested_at?->toIso8601String(),
                'resolved_at' => $request->resolved_at?->toIso8601String(),
            ])->all();
    }
}
