<?php

namespace App\Services\Member;

use App\Models\MemberConsent;
use App\Models\User;

/**
 * Captures and withdraws consents in an auditable way (DPDP S.6).
 */
class ConsentService
{
    public function __construct(
        private readonly MemberAuditService $audit,
    ) {}

    /**
     * Record the mandatory consents captured during registration plus any
     * optional ones (e.g. marketing) the member explicitly opted into.
     *
     * Mandatory purposes (account creation, terms, privacy notice) are always
     * written so the controller can demonstrate the lawful basis for the
     * processing. Optional purposes are only written when the member opted
     * in — a member who declined marketing must not carry a phantom consent
     * record.
     *
     * @param  array<string, bool>  $consents
     */
    public function recordInitialConsents(User $user, array $consents, string $method = 'app'): void
    {
        $map = [
            'terms_accepted' => ['purpose' => 'terms_of_service', 'policy_type' => 'terms', 'version' => config('member.legal.terms_version')],
            'privacy_accepted' => ['purpose' => 'privacy_policy', 'policy_type' => 'privacy', 'version' => config('member.legal.privacy_version')],
            'marketing_opt_in' => ['purpose' => 'marketing', 'policy_type' => 'marketing', 'version' => config('member.legal.marketing_version')],
            'notifications_opt_in' => ['purpose' => 'notifications', 'policy_type' => 'privacy', 'version' => config('member.legal.privacy_version')],
        ];

        $mandatory = (array) config('member.legal.mandatory_purposes', ['account_creation', 'terms_of_service', 'privacy_policy']);

        foreach ($map as $key => $meta) {
            $granted = (bool) ($consents[$key] ?? false);

            // Terms & privacy are mandatory; record the refusal too so the
            // trail shows the member was asked and declined.
            if (! $granted && ! in_array($meta['purpose'], $mandatory, true)) {
                continue;
            }

            $this->record($user, $meta['purpose'], $meta['policy_type'], (string) $meta['version'], $granted, $method);
        }

        // Account creation is the processing the member asked for by
        // registering; it is granted by the act of registering.
        if (in_array('account_creation', $mandatory, true)) {
            $this->record(
                $user,
                'account_creation',
                'privacy',
                (string) config('member.legal.privacy_version'),
                true,
                $method
            );
        }

        $this->audit->log('consent_updated', $user, null, 'Initial consents captured during registration.', [
            'consents' => $consents,
        ]);
    }

    public function record(User $user, string $purpose, string $policyType, string $version, bool $granted, string $method = 'app'): MemberConsent
    {
        return MemberConsent::create([
            'user_id' => $user->getKey(),
            'purpose' => $purpose,
            'policy_type' => $policyType,
            'policy_version' => $version,
            'granted' => $granted,
            'granted_at' => $granted ? now() : null,
            'withdrawn_at' => $granted ? null : now(),
            'method' => $method,
            'ip_address' => request()->ip(),
            'user_agent' => (string) request()->userAgent(),
        ]);
    }

    /**
     * Withdraw a previously granted consent (DPDP S.6(4)-(6)).
     */
    public function withdraw(User $user, string $purpose, ?User $actor = null): void
    {
        $active = $user->consents()
            ->where('purpose', $purpose)
            ->whereNull('withdrawn_at')
            ->where('granted', true)
            ->get();

        foreach ($active as $consent) {
            $consent->forceFill(['withdrawn_at' => now(), 'granted' => false])->save();
        }

        $this->audit->log('consent_updated', $user, $actor, "Consent withdrawn for purpose [{$purpose}].");
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function summary(User $user): array
    {
        return $user->consents()
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (MemberConsent $consent) => [
                'id' => $consent->id,
                'purpose' => $consent->purpose,
                'policy_type' => $consent->policy_type,
                'policy_version' => $consent->policy_version,
                'granted' => $consent->granted,
                'active' => $consent->isActive(),
                'granted_at' => $consent->granted_at?->toIso8601String(),
                'withdrawn_at' => $consent->withdrawn_at?->toIso8601String(),
                'method' => $consent->method,
            ])
            ->all();
    }
}
