<?php

namespace App\Services\Member;

use App\Models\DataRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Data Principal rights under the DPDP Act 2023:
 * access (S.11), correction & erasure (S.12), grievance (S.13).
 */
class DataRightsService
{
    public function __construct(
        private readonly ConsentService $consents,
        private readonly MemberAuditService $audit,
    ) {}

    /**
     * Open a rights request on behalf of a member.
     */
    public function open(User $user, string $type, ?string $details = null, array $payload = []): DataRequest
    {
        $request = DataRequest::create([
            'user_id' => $user->getKey(),
            'type' => $type,
            'status' => DataRequest::STATUS_PENDING,
            'details' => $details,
            'payload' => $payload ?: null,
            'requested_at' => now(),
        ]);

        $this->audit->log('data_request_created', $user, null, "Data request [{$type}] opened.", [
            'data_request_id' => $request->id,
        ]);

        return $request;
    }

    /**
     * Apply a correction request to allowed profile fields immediately and mark
     * it complete.
     */
    public function applyCorrection(User $user, array $changes, ?User $actor = null): DataRequest
    {
        $allowed = ['name', 'email', 'mobile', 'country_code'];

        DB::transaction(function () use ($user, $changes, $allowed) {
            $user->fill(collect($changes)->only($allowed)->all())->save();
        });

        $request = $this->open($user, DataRequest::TYPE_CORRECTION, 'Member-requested correction.', $changes);
        $request->forceFill([
            'status' => DataRequest::STATUS_COMPLETED,
            'resolved_at' => now(),
            'handled_by' => $actor?->getKey(),
            'response' => 'Profile details updated as requested.',
        ])->save();

        return $request;
    }

    /**
     * Build a portable snapshot of the member's personal data (S.11 access).
     *
     * @return array<string, mixed>
     */
    public function export(User $user): array
    {
        $user->loadMissing(['consents', 'dataRequests']);

        return [
            'generated_at' => now()->toIso8601String(),
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'mobile' => $user->mobile,
                'country_code' => $user->country_code,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'mobile_verified_at' => $user->mobile_verified_at?->toIso8601String(),
                'registration_source' => $user->registration_source,
                'member_status' => $user->member_status,
                'created_at' => $user->created_at?->toIso8601String(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
            ],
            'consents' => $this->consents->summary($user),
            'data_requests' => $user->dataRequests->map(fn (DataRequest $request) => [
                'type' => $request->type,
                'status' => $request->status,
                'requested_at' => $request->requested_at?->toIso8601String(),
                'resolved_at' => $request->resolved_at?->toIso8601String(),
            ])->all(),
        ];
    }

    /**
     * Erase personal data. The account is anonymised and disabled so audit and
     * legal-hold records survive, but identifying data is removed.
     */
    public function erase(User $user, ?User $actor = null, string $reason = ''): DataRequest
    {
        DB::transaction(function () use ($user) {
            $user->tokens()->delete();

            $user->forceFill([
                'name' => 'Deleted member',
                'email' => 'deleted+'.$user->getKey().'@removed.local',
                'mobile' => null,
                'country_code' => null,
                'email_verified_at' => null,
                'mobile_verified_at' => null,
                'member_status' => 'deleted',
                'is_active' => false,
                'deactivated_at' => now(),
            ])->save();
        });

        $request = $this->open($user, DataRequest::TYPE_ERASURE, $reason ?: 'Member requested erasure.');
        $request->forceFill([
            'status' => DataRequest::STATUS_COMPLETED,
            'resolved_at' => now(),
            'handled_by' => $actor?->getKey(),
            'response' => 'Personal data erased and account anonymised.',
        ])->save();

        $this->audit->log('deleted', $user, $actor, 'Personal data erased (right to erasure).', [
            'data_request_id' => $request->id,
        ]);

        return $request;
    }
}
