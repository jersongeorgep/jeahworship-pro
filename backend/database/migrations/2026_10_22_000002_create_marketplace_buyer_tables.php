<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buyer facing marketplace tables: saved addresses, coupons and the
     * upgraded shopping cart.
     */
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('label')->nullable();
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->string('line1');
            $table->string('line2')->nullable();
            $table->string('area')->nullable();
            $table->string('city');
            $table->string('state');
            $table->string('pincode', 12);
            $table->string('country')->default('India');
            $table->string('landmark')->nullable();
            $table->boolean('is_default')->default(false);
            $table->enum('type', ['shipping', 'billing'])->default('shipping');
            $table->timestamps();

            $table->index(['user_id', 'type'], 'addresses_user_type_index');
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('code')->unique();
            $table->string('description')->nullable();
            $table->enum('type', ['fixed', 'percentage'])->default('percentage');
            $table->decimal('value', 10, 2)->default(0);
            $table->decimal('min_order_amount', 10, 2)->default(0);
            $table->decimal('max_discount_amount', 10, 2)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('usage_count')->default(0);
            $table->unsignedInteger('per_user_limit')->default(1);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            // A coupon may be restricted to one seller or one category.
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('marketplace_category_id')->nullable()->constrained('marketplace_categories')->nullOnDelete();
            $table->boolean('applies_to_shipping')->default(false);
            // When true the coupon also waives the buyer platform fee.
            $table->boolean('waives_buyer_fee')->default(false);
            $table->timestamps();

            $table->index(['is_active', 'expires_at'], 'coupons_active_expiry_index');
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('coupon_id')->constrained('coupons')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('checkout_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();

            $table->index(['coupon_id', 'user_id'], 'coupon_redemptions_coupon_user_index');
        });

        $this->addColumn('cart_items', 'product_variation_id', fn (Blueprint $t) => $t->unsignedBigInteger('product_variation_id')->nullable());
        // Price is snapshotted so the cart can show what the buyer added even
        // after the seller changes the price.
        $this->addColumn('cart_items', 'unit_price', fn (Blueprint $t) => $t->decimal('unit_price', 10, 2)->nullable());
        $this->addColumn('cart_items', 'reserved_at', fn (Blueprint $t) => $t->timestamp('reserved_at')->nullable());

        $this->addForeign('cart_items', ['product_variation_id'], 'product_variations', ['id'], 'set null');

        Schema::table('cart_items', function (Blueprint $table) {
            if (! Schema::hasIndex('cart_items', 'cart_items_user_product_index')) {
                $table->index(['user_id', 'product_id'], 'cart_items_user_product_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropIndex('cart_items_user_product_index');
            $table->dropConstrainedForeignId('product_variation_id');
            $table->dropColumn(['unit_price', 'reserved_at']);
        });

        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('addresses');
    }

    /**
     * Add a single column when it is not already present.
     */
    private function addColumn(string $table, string $column, callable $definition): void
    {
        if (Schema::hasColumn($table, $column)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($definition) {
            $definition($blueprint);
        });
    }

    /**
     * Add a foreign key constraint when it is not already present.
     */
    private function addForeign(string $table, array $columns, string $refTable, array $refColumns, string $onDelete): void
    {
        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return;
            }
        }

        $existing = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$table, $columns[0]]
        );

        if ($existing !== []) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $columns, $refTable, $refColumns, $onDelete) {
            $blueprint->foreign($columns, $table.'_'.implode('_', $columns).'_foreign')
                ->references($refColumns)
                ->on($refTable)
                ->onDelete($onDelete);
        });
    }
};
