<?php

namespace App\Services\Member;

use App\Models\MemberAuditLog;
use App\Models\User;

/**
 * Writes append-only audit entries for member lifecycle & admin actions.
 */
class MemberAuditService
{
    public function log(string $action, ?User $member = null, ?User $actor = null, string $description = '', array $meta = []): MemberAuditLog
    {
        return MemberAuditLog::create([
            'user_id' => $member?->getKey(),
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'description' => $description ?: null,
            'meta' => $meta ?: null,
            'ip_address' => request()->ip(),
            'user_agent' => (string) request()->userAgent(),
        ]);
    }
}
