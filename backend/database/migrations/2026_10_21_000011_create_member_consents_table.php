<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Immutable, auditable record of every consent a member gives or
     * withdraws. Required under the DPDP Act 2023 (S.6) — consent must be
     * free, specific, informed, unconditional and unambiguous, and the
     * controller must be able to demonstrate it.
     */
    public function up(): void
    {
        Schema::create('member_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // Which notice / policy the consent refers to.
            $table->string('purpose', 100)->index();      // e.g. account_creation
            $table->string('policy_type', 50);            // terms | privacy | marketing | ...
            $table->string('policy_version', 30);         // e.g. 2026-10-21
            $table->string('language', 10)->default('en');

            $table->boolean('granted')->default(true);
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();

            // Proof of consent: how, where and from what device it was captured.
            $table->string('method', 30)->default('app');  // app | admin | web
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'purpose', 'policy_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_consents');
    }
};
