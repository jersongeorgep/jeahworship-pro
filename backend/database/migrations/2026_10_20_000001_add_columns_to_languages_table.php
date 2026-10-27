<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('languages')) {
            return;
        }

        Schema::table('languages', function (Blueprint $table) {
            if (! Schema::hasColumn('languages', 'code')) {
                $table->string('code', 10)->unique()->after('id');
            }
            if (! Schema::hasColumn('languages', 'native_name')) {
                $table->string('native_name')->nullable()->after('code');
            }
            if (! Schema::hasColumn('languages', 'english_name')) {
                $table->string('english_name')->nullable()->after('native_name');
            }
            if (! Schema::hasColumn('languages', 'script')) {
                $table->string('script', 32)->nullable()->after('english_name');
            }
            if (! Schema::hasColumn('languages', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('script');
            }
            if (! Schema::hasColumn('languages', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('is_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('languages', function (Blueprint $table) {
            foreach (['code', 'native_name', 'english_name', 'script', 'is_active', 'sort_order'] as $column) {
                if (Schema::hasColumn('languages', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
