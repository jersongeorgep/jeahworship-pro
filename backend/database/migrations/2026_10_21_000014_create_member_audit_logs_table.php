<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only audit trail of every administrative or lifecycle action on a
     * member account. Supports DPDP accountability (S.8) and grievance
     * investigations.
     */
    public function up(): void
    {
        Schema::create('member_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('actor_id')->nullable()->constrained('users')->onDelete('set null');

            $table->string('action', 60)->index();  // registered | activated | deactivated | verified | deleted | consent_updated | data_request_*
            $table->string('description')->nullable();
            $table->json('meta')->nullable();       // before/after snapshots, request context

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_audit_logs');
    }
};
