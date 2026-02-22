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
        // Add fields to existing jeah_books to match new requirements
        if (Schema::hasTable('jeah_books')) {
            Schema::table('jeah_books', function (Blueprint $table) {
                if (!Schema::hasColumn('jeah_books', 'category_id')) {
                    $table->unsignedBigInteger('category_id')->nullable()->after('cate_id');
                }
                if (!Schema::hasColumn('jeah_books', 'description')) {
                    $table->text('description')->nullable()->after('books_name');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('jeah_books')) {
            Schema::table('jeah_books', function (Blueprint $table) {
                $table->dropColumn(['category_id', 'description']);
            });
        }
    }
};
