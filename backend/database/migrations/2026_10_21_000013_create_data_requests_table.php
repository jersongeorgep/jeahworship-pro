<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data Principal rights requests under the DPDP Act 2023:
     *   - access   (S.11) right to a summary of personal data
     *   - correction / completion / updating (S.12)
     *   - erasure  (S.12) right to erasure
     *   - grievance (S.13) right to grievance redressal
     *   - consent_withdrawal (S.6)
     */
    public function up(): void
    {
        Schema::create('data_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            $table->string('type', 30)->index();  // access | correction | erasure | grievance | consent_withdrawal
            $table->string('status', 20)->default('pending')->index(); // pending | in_progress | completed | rejected

            $table->text('details')->nullable();          // member's request message
            $table->json('payload')->nullable();          // correction values / export snapshot
            $table->text('response')->nullable();         // admin resolution notes
            $table->foreignId('handled_by')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamp('requested_at')->nullable();
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_requests');
    }
};
