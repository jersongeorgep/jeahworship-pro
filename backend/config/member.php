<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Member (mobile / tablet app) registration & verification
    |--------------------------------------------------------------------------
    |
    | Configuration for the app onboarding workflow and the DPDP Act 2023
    | compliance controls (consent, verification, retention).
    |
    */

    // Role assigned to self-registered app members.
    'role' => env('MEMBER_ROLE', 'member'),

    // registration_source value stored on the users row.
    'source' => 'app',

    'otp' => [
        // Length of the numeric OTP.
        'length' => (int) env('MEMBER_OTP_LENGTH', 6),

        // How long a code stays valid.
        'ttl_minutes' => (int) env('MEMBER_OTP_TTL', 10),

        // Resend cool-down between code requests.
        'resend_cooldown_seconds' => (int) env('MEMBER_OTP_COOLDOWN', 60),

        // Maximum wrong attempts before a code is burned.
        'max_attempts' => (int) env('MEMBER_OTP_MAX_ATTEMPTS', 5),

        // When true, the API returns the OTP in the response (local/dev only).
        'expose_in_response' => (bool) env('MEMBER_OTP_EXPOSE', false),

        // Channel used to verify the mobile number.
        'mobile_channel' => env('MEMBER_OTP_MOBILE_CHANNEL', 'whatsapp'),

        'channels' => [
            'email' => [
                'class' => App\Services\Otp\EmailOtpChannel::class,
            ],
            'whatsapp' => [
                'class' => App\Services\Otp\WhatsAppOtpChannel::class,
                'token' => env('MEMBER_WHATSAPP_TOKEN', ''),
                'phone_id' => env('MEMBER_WHATSAPP_PHONE_ID', ''),
                'template' => env('MEMBER_WHATSAPP_TEMPLATE', 'jeahworship_otp'),
            ],
            'sms' => [
                'class' => App\Services\Otp\LogOtpChannel::class,
                'arguments' => ['channel' => 'sms'],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Consent & legal
    |--------------------------------------------------------------------------
    |
    | Bump the versions whenever the notices change. Every consent record stores
    | the version the member actually accepted so the controller can prove which
    | notice was in force at the time of collection (DPDP S.6, S.8(5)).
    |
    */

    'legal' => [
        'terms_version' => env('MEMBER_TERMS_VERSION', '2026-10-21'),
        'privacy_version' => env('MEMBER_PRIVACY_VERSION', '2026-10-21'),
        'terms_url' => env('MEMBER_TERMS_URL', '/legal/terms'),
        'privacy_url' => env('MEMBER_PRIVACY_URL', '/legal/privacy'),
        'marketing_version' => env('MEMBER_MARKETING_VERSION', '2026-10-21'),

        // Purposes that may never be switched off — the app cannot be used
        // without them (DPDP S.6(2) permits the processing that is necessary
        // for the service to be provided).
        'mandatory_purposes' => ['account_creation', 'terms_of_service', 'privacy_policy'],

        // Purposes that are optional and default to "not opted in".
        'optional_purposes' => ['marketing', 'notifications'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Grievance officer (DPDP S.13(2) — contact details published in the
    | notice and available on the notice page of the app)
    |--------------------------------------------------------------------------
    */

    'grievance' => [
        'name' => env('MEMBER_GRIEVANCE_NAME', 'Data Protection Grievance Officer'),
        'email' => env('MEMBER_GRIEVANCE_EMAIL', 'privacy@jeahworship.in'),
        'phone' => env('MEMBER_GRIEVANCE_PHONE', ''),
        'address' => env('MEMBER_GRIEVANCE_ADDRESS', ''),
        // Working days / hours the grievance officer is available.
        'timing' => env('MEMBER_GRIEVANCE_TIMING', 'Monday to Saturday, 10:00 AM to 6:00 PM IST'),

        // Response window for data principal requests, in days.
        'response_days' => (int) env('MEMBER_RESPONSE_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Data retention (DPDP S.8(7) — erase when the purpose is no longer served)
    |--------------------------------------------------------------------------
    */

    'retention' => [
        'inactive_account_days' => (int) env('MEMBER_RETENTION_INACTIVE_DAYS', 730),
        'verification_code_days' => (int) env('MEMBER_RETENTION_OTP_DAYS', 30),
        'audit_log_days' => (int) env('MEMBER_RETENTION_AUDIT_DAYS', 1825),
        'consent_log_days' => (int) env('MEMBER_RETENTION_CONSENT_DAYS', 1825),
        'data_request_days' => (int) env('MEMBER_RETENTION_REQUEST_DAYS', 1825),
        // Unverified accounts that never completed registration.
        'pending_account_days' => (int) env('MEMBER_RETENTION_PENDING_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    */

    'security' => [
        // bcrypt rounds used for OTP hashing.
        'otp_hash_rounds' => (int) env('MEMBER_OTP_HASH_ROUNDS', 10),
        // Mask the mobile number when showing member records to staff.
        'mask_mobile' => (bool) env('MEMBER_MASK_MOBILE', false),
    ],

];
