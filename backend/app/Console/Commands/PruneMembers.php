<?php

namespace App\Console\Commands;

use App\Models\DataRequest;
use App\Models\MemberAuditLog;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Console\Command;

/**
 * Enforces the data-retention windows configured in config/member.php.
 *
 * DPDP Act 2023 requires personal data to be erased once the purpose for
 * which it was collected is no longer served. This command is intentionally
 * conservative: it deletes stale verification codes, expires old audit/consent
 * trails, and anonymises members who registered but never verified within the
 * pending window. It never touches active members.
 */
class PruneMembers extends Command
{
    protected $signature = 'members:prune
        {--dry-run : Report what would be pruned without deleting anything}
        {--force : Skip the confirmation prompt}';

    protected $description = 'Prune stale member data according to the retention policy';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $otpDays = (int) config('member.retention.verification_code_days', 30);
        $auditDays = (int) config('member.retention.audit_log_days', 1825);
        $requestDays = (int) config('member.retention.data_request_days', 1825);
        $pendingDays = (int) config('member.retention.pending_account_days', 30);

        $otpCutoff = now()->subDays($otpDays);
        $auditCutoff = now()->subDays($auditDays);
        $requestCutoff = now()->subDays($requestDays);
        $pendingCutoff = now()->subDays($pendingDays);

        $pendingMembers = User::query()
            ->members()
            ->where('member_status', User::STATUS_PENDING)
            ->where('created_at', '<', $pendingCutoff)
            ->whereNull('email_verified_at')
            ->whereNull('mobile_verified_at');

        $counts = [
            'verification_codes' => VerificationCode::query()
                ->where('created_at', '<', $otpCutoff)
                ->where(fn ($query) => $query->whereNotNull('consumed_at')->orWhere('expires_at', '<', $otpCutoff))
                ->count(),
            'pending_members' => (clone $pendingMembers)->count(),
            'audit_logs' => MemberAuditLog::query()->where('created_at', '<', $auditCutoff)->count(),
            'data_requests' => DataRequest::query()
                ->where('created_at', '<', $requestCutoff)
                ->whereIn('status', [DataRequest::STATUS_COMPLETED, DataRequest::STATUS_REJECTED])
                ->count(),
        ];

        $this->table(['Dataset', 'Rows'], collect($counts)->map(fn ($total, $dataset) => [$dataset, $total])->values()->all());

        if ($dryRun) {
            $this->info('Dry run complete — nothing was deleted.');

            return self::SUCCESS;
        }

        if (array_sum($counts) === 0) {
            $this->info('Nothing to prune.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Apply the retention policy and delete these rows?')) {
            $this->warn('Aborted.');

            return self::FAILURE;
        }

        $deleted = [];

        $deleted['verification_codes'] = VerificationCode::query()
            ->where('created_at', '<', $otpCutoff)
            ->where(fn ($query) => $query->whereNotNull('consumed_at')->orWhere('expires_at', '<', $otpCutoff))
            ->delete();

        // Never-verified registrations older than the pending window are
        // anonymised rather than hard-deleted so the audit trail survives.
        $anonymised = 0;
        (clone $pendingMembers)->orderBy('id')->chunkById(100, function ($members) use (&$anonymised) {
            foreach ($members as $member) {
                $member->forceFill([
                    'name' => 'Deleted member',
                    'email' => 'deleted+'.$member->getKey().'@removed.local',
                    'mobile' => null,
                    'country_code' => null,
                    'member_status' => User::STATUS_DELETED,
                    'is_active' => false,
                    'deactivated_at' => now(),
                ])->save();

                $member->tokens()->delete();
                $anonymised++;
            }
        });
        $deleted['pending_members_anonymised'] = $anonymised;

        $deleted['audit_logs'] = MemberAuditLog::query()->where('created_at', '<', $auditCutoff)->delete();

        $deleted['data_requests'] = DataRequest::query()
            ->where('created_at', '<', $requestCutoff)
            ->whereIn('status', [DataRequest::STATUS_COMPLETED, DataRequest::STATUS_REJECTED])
            ->delete();

        $this->table(['Dataset', 'Affected'], collect($deleted)->map(fn ($total, $dataset) => [$dataset, $total])->values()->all());
        $this->info('Retention policy applied.');

        return self::SUCCESS;
    }
}
