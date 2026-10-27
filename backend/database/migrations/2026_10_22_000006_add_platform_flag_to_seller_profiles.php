<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jeah Worship also sells its own products. Its seller profile is flagged
     * as the platform store so the catalogue can badge it as official and the
     * admin panel may manage those listings directly.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('seller_profiles', 'is_platform')) {
            Schema::table('seller_profiles', function (Blueprint $table) {
                $table->boolean('is_platform')->default(false)->after('user_id');
                $table->index('is_platform', 'seller_profiles_is_platform_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('seller_profiles', 'is_platform')) {
            Schema::table('seller_profiles', function (Blueprint $table) {
                $table->dropIndex('seller_profiles_is_platform_index');
                $table->dropColumn('is_platform');
            });
        }
    }
};
