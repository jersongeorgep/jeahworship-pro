<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marketplace configuration: the fee rules an administrator can tune,
     * a small key/value store for policy switches and the seller onboarding
     * profile.
     */
    public function up(): void
    {
        $this->createTable('platform_fee_rules', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            // buyer = charged on top of the price, seller = deducted from earnings.
            $table->enum('side', ['buyer', 'seller'])->index();
            $table->enum('type', ['fixed', 'percentage'])->default('percentage');
            $table->decimal('value', 10, 4)->default(0);
            $table->foreignId('marketplace_category_id')->nullable()->constrained('marketplace_categories')->nullOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('min_fee', 10, 2)->nullable();
            $table->decimal('max_fee', 10, 2)->nullable();
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();

            $table->index(['side', 'is_active', 'priority'], 'platform_fee_rules_side_active_priority_index');
        });

        $this->createTable('marketplace_settings', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string');
            $table->string('label')->nullable();
            $table->string('group', 50)->default('general');
            $table->text('description')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('group', 'marketplace_settings_group_index');
        });

        $this->createTable('seller_profiles', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('display_name')->nullable();
            $table->string('business_name')->nullable();
            $table->text('bio')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('gst_number', 20)->nullable();
            $table->string('pan_number', 20)->nullable();
            $table->enum('status', ['pending', 'approved', 'suspended', 'rejected'])->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('bank_account_last4', 4)->nullable();
            $table->string('bank_ifsc', 20)->nullable();
            $table->string('upi_id')->nullable();
            $table->unsignedInteger('total_listings')->default(0);
            $table->unsignedInteger('total_sold')->default(0);
            $table->decimal('rating_average', 3, 2)->default(0);
            $table->timestamps();

            $table->index('status', 'seller_profiles_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_profiles');
        Schema::dropIfExists('marketplace_settings');
        Schema::dropIfExists('platform_fee_rules');
    }

    /**
     * Create a table only when it does not exist yet.
     */
    private function createTable(string $name, callable $callback): void
    {
        if (Schema::hasTable($name)) {
            return;
        }

        Schema::create($name, $callback);
    }
};
