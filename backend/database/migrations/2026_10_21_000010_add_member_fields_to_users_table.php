<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend the shared users table with the fields the mobile / tablet app
     * registration & verification workflow needs. Admin users simply keep the
     * defaults, so this stays backward compatible.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Mobile number verification (email uses the built-in email_verified_at).
            if (! Schema::hasColumn('users', 'mobile_verified_at')) {
                $table->timestamp('mobile_verified_at')->nullable()->after('email_verified_at');
            }

            if (! Schema::hasColumn('users', 'country_code')) {
                $table->string('country_code', 8)->nullable()->after('mobile');
            }

            // Registered via app / admin / seeded. Lets the admin panel isolate
            // self-registered app members from back-office users.
            if (! Schema::hasColumn('users', 'registration_source')) {
                $table->string('registration_source', 20)->default('admin')->index()->after('is_active');
            }

            // Onboarding lifecycle for app members.
            // pending  -> registered, awaiting OTP verification
            // active   -> both email + mobile verified, can use the app
            // inactive -> deactivated by an admin
            if (! Schema::hasColumn('users', 'member_status')) {
                $table->string('member_status', 20)->default('active')->index()->after('registration_source');
            }

            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('member_status');
            }

            if (! Schema::hasColumn('users', 'last_login_ip')) {
                $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            }

            if (! Schema::hasColumn('users', 'deactivated_at')) {
                $table->timestamp('deactivated_at')->nullable()->after('last_login_ip');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach ([
                'mobile_verified_at',
                'country_code',
                'registration_source',
                'member_status',
                'last_login_at',
                'last_login_ip',
                'deactivated_at',
            ] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
