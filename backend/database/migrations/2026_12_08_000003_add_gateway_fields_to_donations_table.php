<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->string('gateway', 40)->default('fake')->after('payment_method');
            $table->string('gateway_order_id', 191)->nullable()->index()->after('gateway');
            $table->string('gateway_payment_id', 191)->nullable()->index()->after('gateway_order_id');
            $table->string('gateway_signature', 255)->nullable()->after('gateway_payment_id');
            $table->json('gateway_payload')->nullable()->after('gateway_signature');
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropColumn([
                'gateway',
                'gateway_order_id',
                'gateway_payment_id',
                'gateway_signature',
                'gateway_payload',
            ]);
        });
    }
};
