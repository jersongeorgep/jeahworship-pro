<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('donor_name', 150);
            $table->string('donor_email', 150)->nullable();
            $table->string('donor_phone', 40)->nullable();
            $table->string('purpose', 120)->default('General Ministry');
            $table->decimal('amount', 12, 2);
            $table->string('currency', 8)->default('INR');
            $table->string('payment_method', 32)->default('upi');
            $table->string('payment_reference', 120)->nullable();
            $table->string('status', 24)->default('completed');
            $table->text('notes')->nullable();
            $table->timestamp('donated_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'donated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
