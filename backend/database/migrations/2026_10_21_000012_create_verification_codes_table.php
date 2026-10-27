<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One-time passwords for email & mobile verification. Codes are stored
     * hashed, are single-use, expire after a short window and track failed
     * attempts so the API can rate-limit abuse.
     */
    public function up(): void
    {
        Schema::create('verification_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');

            // Destination can be an email address, mobile number or both during
            // registration (before a user row exists we key on the identifier).
            $table->string('identifier', 191)->index();   // email or mobile
            $table->string('channel', 20)->index();       // email | whatsapp | sms
            $table->string('purpose', 30)->default('registration'); // registration | login | password_reset

            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);

            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('ip_address', 45)->nullable();

            $table->timestamps();

            $table->index(['identifier', 'channel', 'purpose']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_codes');
    }
};
