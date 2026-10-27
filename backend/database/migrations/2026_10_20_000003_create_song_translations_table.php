<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('song_translations', function (Blueprint $table) {
            $table->id();
            $table->string('translatable_type'); // App\Models\JeahChapter, App\Models\Content, ...
            $table->unsignedBigInteger('translatable_id');
            $table->string('language_code', 10);
            $table->string('language_name');
            $table->string('type', 20)->default('translation'); // translation | romanization
            $table->string('title')->nullable();
            $table->longText('body');
            $table->string('status', 20)->default('published'); // draft | published
            $table->string('ai_model', 64)->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['translatable_type', 'translatable_id', 'language_code', 'type'],
                'song_translations_unique'
            );
            $table->index('language_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('song_translations');
    }
};
