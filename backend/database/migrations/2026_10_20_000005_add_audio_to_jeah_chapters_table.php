<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Repair legacy timestamp columns first. The imported schema defines
        // updated_at with an invalid default ('0000-00-00 00:00:00'), which
        // makes MySQL 8 strict mode reject any ALTER TABLE on this table.
        $this->repairLegacyTimestamps();

        Schema::table('jeah_chapters', function (Blueprint $table) {
            if (! Schema::hasColumn('jeah_chapters', 'audio_path')) {
                $table->string('audio_path')->nullable()->after('chapter');
            }

            if (! Schema::hasColumn('jeah_chapters', 'audio_duration')) {
                $table->unsignedInteger('audio_duration')->nullable()->after('audio_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('jeah_chapters', function (Blueprint $table) {
            if (Schema::hasColumn('jeah_chapters', 'audio_duration')) {
                $table->dropColumn('audio_duration');
            }

            if (Schema::hasColumn('jeah_chapters', 'audio_path')) {
                $table->dropColumn('audio_path');
            }
        });
    }

    private function repairLegacyTimestamps(): void
    {
        if (! Schema::hasTable('jeah_chapters')) {
            return;
        }

        DB::statement('ALTER TABLE `jeah_chapters` MODIFY `created_at` TIMESTAMP NULL DEFAULT NULL');
        DB::statement('ALTER TABLE `jeah_chapters` MODIFY `updated_at` TIMESTAMP NULL DEFAULT NULL');
    }
};
