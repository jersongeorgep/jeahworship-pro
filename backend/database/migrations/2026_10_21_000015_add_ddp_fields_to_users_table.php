<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * DPDP Act 2023 support columns on the member record.
     *
     * - marketing_opt_in        quick filter for promotional communication
     * - terms_version           version of the terms the member accepted
     * - privacy_policy_version  version of the privacy notice accepted
     *
     * The authoritative consent history still lives in `member_consents`; these
     * columns denormalise the *current* state so the admin panel can find
     * members who registered under a superseded notice without a join.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'marketing_opt_in')) {
                $table->boolean('marketing_opt_in')->default(false)->after('member_status');
            }

            if (! Schema::hasColumn('users', 'terms_version')) {
                $table->string('terms_version', 30)->nullable()->after('marketing_opt_in');
            }

            if (! Schema::hasColumn('users', 'privacy_policy_version')) {
                $table->string('privacy_policy_version', 30)->nullable()->after('terms_version');
            }
        });

        // Admin listings filter on source + status together.
        Schema::table('users', function (Blueprint $table) {
            $index = 'users_registration_source_member_status_index';

            if (! Schema::hasIndex('users', $index)) {
                $table->index(['registration_source', 'member_status'], $index);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasIndex('users', 'users_registration_source_member_status_index')) {
                $table->dropIndex('users_registration_source_member_status_index');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            foreach (['privacy_policy_version', 'terms_version', 'marketing_opt_in'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
