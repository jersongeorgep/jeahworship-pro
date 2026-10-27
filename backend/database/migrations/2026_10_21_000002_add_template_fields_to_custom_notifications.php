<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_notifications', function (Blueprint $table) {
            if (! Schema::hasColumn('custom_notifications', 'template_id')) {
                $table->foreignId('template_id')->nullable()->constrained('notification_templates')->onDelete('set null');
            }
            if (! Schema::hasColumn('custom_notifications', 'subject')) {
                $table->string('subject')->nullable();
            }
            if (! Schema::hasColumn('custom_notifications', 'email_body')) {
                $table->longText('email_body')->nullable();
            }
            if (! Schema::hasColumn('custom_notifications', 'push_body')) {
                $table->longText('push_body')->nullable();
            }
            if (! Schema::hasColumn('custom_notifications', 'sms_body')) {
                $table->longText('sms_body')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('custom_notifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('template_id');
            $table->dropColumn(['subject', 'email_body', 'push_body', 'sms_body']);
        });
    }
};
