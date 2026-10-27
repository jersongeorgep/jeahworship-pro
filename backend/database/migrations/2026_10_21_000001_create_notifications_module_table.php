<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('custom_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->enum('type', ['death', 'birthday', 'promotion', 'transfer', 'convention', 'general'])->index();
            $table->enum('content_type', ['text', 'image', 'image_with_text'])->default('text');
            $table->longText('message')->nullable();
            $table->string('image_path')->nullable();
            $table->enum('template_type', ['death_template', 'other_template'])->default('other_template');
            $table->json('recipients')->nullable(); // store user ids or all
            $table->enum('target_audience', ['all', 'specific', 'center', 'local', 'role'])->default('all');
            $table->json('target_filters')->nullable();
            $table->boolean('send_email')->default(false);
            $table->boolean('send_push')->default(true);
            $table->boolean('send_sms')->default(false);
            $table->enum('status', ['draft', 'scheduled', 'sent', 'failed'])->default('draft');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });

        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['death', 'birthday', 'promotion', 'transfer', 'convention', 'general']);
            $table->enum('template_for', ['death_template', 'other_template']);
            $table->text('subject')->nullable();
            $table->longText('email_body')->nullable();
            $table->longText('push_body')->nullable();
            $table->longText('sms_body')->nullable();
            $table->json('placeholders')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('device_token')->unique();
            $table->enum('device_type', ['android', 'ios', 'web'])->nullable();
            $table->string('device_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('custom_notification_id')->nullable()->constrained('custom_notifications')->onDelete('set null');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('channel', ['mail', 'push', 'sms', 'database']);
            $table->enum('status', ['sent', 'failed', 'pending']);
            $table->text('response')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('user_devices');
        Schema::dropIfExists('notification_templates');
        Schema::dropIfExists('custom_notifications');
        Schema::dropIfExists('notifications');
    }
};
