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
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // Spiritual
            $table->enum('isTPM', ['yes', 'no']);
            $table->unsignedBigInteger('center')->nullable();
            $table->unsignedBigInteger('local')->nullable();
            $table->string('church_name')->nullable();
            $table->string('place')->nullable();
            $table->string('minister')->nullable();

            // Personal
            $table->string('profile_image')->nullable();
            $table->date('dob')->nullable();
            $table->string('gender')->nullable();
            $table->string('job')->nullable();
            $table->text('present_address')->nullable();
            $table->text('current_address')->nullable();
            $table->date('saved_date')->nullable();
            $table->date('baptized_date')->nullable();
            $table->date('holyspirit_date')->nullable();

            $table->integer('profile_completed')->default(0); // 0 / 1 / 2

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
