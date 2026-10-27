<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Worship Content
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('song'); // song, message, etc.
            $table->unsignedBigInteger('old_id')->nullable()->index(); // For migration from old system
            $table->foreignId('category_id')->nullable()->constrained('categories')->onDelete('set null');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_updated_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. Multi-language Translations
        Schema::create('content_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained()->onDelete('cascade');
            $table->foreignId('language_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->longText('body'); // Formatted text/JSON
            $table->timestamps();
            
            $table->unique(['content_id', 'language_id']);
        });

        // 3. User Engagement
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('content_id')->constrained()->onDelete('cascade');
            $table->timestamps();
            
            $table->unique(['user_id', 'content_id']);
        });

        Schema::create('user_activity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('content_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('type'); // view, search, sycn
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        // 4. Product Enhancements (Product Images)
        Schema::create('product_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->string('path');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_media');
        Schema::dropIfExists('user_activity');
        Schema::dropIfExists('bookmarks');
        Schema::dropIfExists('content_translations');
        Schema::dropIfExists('contents');
    }
};
