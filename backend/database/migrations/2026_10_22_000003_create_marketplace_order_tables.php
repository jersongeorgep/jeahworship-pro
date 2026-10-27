<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Order, payment and dispute tables.
     *
     * A single checkout (one buyer, one payment) fans out into one order per
     * seller. `checkouts` holds the buyer facing totals, each `orders` row
     * holds the seller specific split, and both are linked through
     * `orders.checkout_id`.
     */
    public function up(): void
    {
        Schema::create('checkouts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->uuid('reference')->unique();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('shipping_amount', 12, 2)->default(0);
            $table->decimal('buyer_fee_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $table->string('coupon_code')->nullable();
            $table->enum('status', ['pending', 'paid', 'failed', 'cancelled', 'expired'])->default('pending');
            $table->string('payment_method')->nullable();
            $table->string('payment_reference')->nullable();
            $table->json('address_snapshot')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['buyer_id', 'created_at'], 'checkouts_buyer_created_index');
        });

        $this->addColumn('coupon_redemptions', 'checkout_id', fn (Blueprint $t) => $t->unsignedBigInteger('checkout_id')->nullable());
        $this->addColumn('coupon_redemptions', 'order_id', fn (Blueprint $t) => $t->unsignedBigInteger('order_id')->nullable());

        $this->addColumn('orders', 'order_number', fn (Blueprint $t) => $t->uuid('order_number')->nullable());
        $this->addColumn('orders', 'checkout_id', fn (Blueprint $t) => $t->unsignedBigInteger('checkout_id')->nullable());
        $this->addColumn('orders', 'seller_id', fn (Blueprint $t) => $t->unsignedBigInteger('seller_id')->nullable());
        $this->addColumn('orders', 'subtotal', fn (Blueprint $t) => $t->decimal('subtotal', 12, 2)->default(0));
        $this->addColumn('orders', 'discount_amount', fn (Blueprint $t) => $t->decimal('discount_amount', 12, 2)->default(0));
        $this->addColumn('orders', 'shipping_amount', fn (Blueprint $t) => $t->decimal('shipping_amount', 12, 2)->default(0));
        $this->addColumn('orders', 'buyer_fee_amount', fn (Blueprint $t) => $t->decimal('buyer_fee_amount', 12, 2)->default(0));
        $this->addColumn('orders', 'seller_fee_amount', fn (Blueprint $t) => $t->decimal('seller_fee_amount', 12, 2)->default(0));
        $this->addColumn('orders', 'tax_amount', fn (Blueprint $t) => $t->decimal('tax_amount', 12, 2)->default(0));
        $this->addColumn('orders', 'seller_payout_amount', fn (Blueprint $t) => $t->decimal('seller_payout_amount', 12, 2)->default(0));
        $this->addColumn('orders', 'payment_reference', fn (Blueprint $t) => $t->string('payment_reference')->nullable());
        $this->addColumn('orders', 'gateway', fn (Blueprint $t) => $t->string('gateway')->nullable());
        $this->addColumn('orders', 'address_snapshot', fn (Blueprint $t) => $t->json('address_snapshot')->nullable());
        $this->addColumn('orders', 'payment_payload', fn (Blueprint $t) => $t->json('payment_payload')->nullable());
        $this->addColumn('orders', 'carrier', fn (Blueprint $t) => $t->string('carrier')->nullable());
        $this->addColumn('orders', 'tracking_number', fn (Blueprint $t) => $t->string('tracking_number')->nullable());
        $this->addColumn('orders', 'tracking_url', fn (Blueprint $t) => $t->string('tracking_url')->nullable());
        $this->addColumn('orders', 'accepted_at', fn (Blueprint $t) => $t->timestamp('accepted_at')->nullable());
        $this->addColumn('orders', 'rejected_at', fn (Blueprint $t) => $t->timestamp('rejected_at')->nullable());
        $this->addColumn('orders', 'rejection_reason', fn (Blueprint $t) => $t->text('rejection_reason')->nullable());
        $this->addColumn('orders', 'shipped_at', fn (Blueprint $t) => $t->timestamp('shipped_at')->nullable());
        $this->addColumn('orders', 'delivered_at', fn (Blueprint $t) => $t->timestamp('delivered_at')->nullable());
        $this->addColumn('orders', 'cancelled_at', fn (Blueprint $t) => $t->timestamp('cancelled_at')->nullable());
        $this->addColumn('orders', 'cancelled_by', fn (Blueprint $t) => $t->string('cancelled_by')->nullable());
        $this->addColumn('orders', 'cancel_reason', fn (Blueprint $t) => $t->text('cancel_reason')->nullable());
        $this->addColumn('orders', 'settlement_status', fn (Blueprint $t) => $t->enum('settlement_status', ['not_eligible', 'pending', 'available', 'settled'])->default('not_eligible'));
        $this->addColumn('orders', 'settlement_due_at', fn (Blueprint $t) => $t->timestamp('settlement_due_at')->nullable());
        $this->addColumn('orders', 'settled_at', fn (Blueprint $t) => $t->timestamp('settled_at')->nullable());
        $this->addColumn('orders', 'return_requested_at', fn (Blueprint $t) => $t->timestamp('return_requested_at')->nullable());
        $this->addColumn('orders', 'return_reason', fn (Blueprint $t) => $t->text('return_reason')->nullable());
        $this->addColumn('orders', 'refunded_amount', fn (Blueprint $t) => $t->decimal('refunded_amount', 12, 2)->default(0));
        $this->addColumn('orders', 'refunded_at', fn (Blueprint $t) => $t->timestamp('refunded_at')->nullable());
        $this->addColumn('orders', 'notes', fn (Blueprint $t) => $t->text('notes')->nullable());

        $this->addForeign('orders', ['checkout_id'], 'checkouts', ['id'], 'set null');
        $this->addForeign('orders', ['seller_id'], 'users', ['id'], 'set null');
        $this->addForeign('coupon_redemptions', ['checkout_id'], 'checkouts', ['id'], 'set null');
        $this->addForeign('coupon_redemptions', ['order_id'], 'orders', ['id'], 'set null');

        DB::statement(
            "ALTER TABLE `orders` MODIFY `status` ENUM('pending','accepted','processing','shipped','delivered','cancelled','rejected','returned','refunded') NOT NULL DEFAULT 'pending'"
        );
        DB::statement(
            "ALTER TABLE `orders` MODIFY `payment_status` ENUM('pending','paid','failed','refunded','partially_refunded') NOT NULL DEFAULT 'pending'"
        );

        // Order numbers are unique once assigned, so a second pass is needed
        // to add the constraint on a table that already holds rows.
        if (! Schema::hasIndex('orders', 'orders_order_number_unique')) {
            DB::statement('ALTER TABLE `orders` ADD UNIQUE KEY `orders_order_number_unique` (`order_number`)');
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasIndex('orders', 'orders_seller_status_index')) {
                $table->index(['seller_id', 'status'], 'orders_seller_status_index');
            }
            if (! Schema::hasIndex('orders', 'orders_buyer_status_index')) {
                $table->index(['user_id', 'status'], 'orders_buyer_status_index');
            }
            if (! Schema::hasIndex('orders', 'orders_settlement_index')) {
                $table->index(['settlement_status', 'settlement_due_at'], 'orders_settlement_index');
            }
        });

        $this->addColumn('order_items', 'product_variation_id', fn (Blueprint $t) => $t->unsignedBigInteger('product_variation_id')->nullable());
        $this->addColumn('order_items', 'product_name', fn (Blueprint $t) => $t->string('product_name')->nullable());
        $this->addColumn('order_items', 'variation_name', fn (Blueprint $t) => $t->string('variation_name')->nullable());
        $this->addColumn('order_items', 'image', fn (Blueprint $t) => $t->string('image')->nullable());
        $this->addColumn('order_items', 'unit_price', fn (Blueprint $t) => $t->decimal('unit_price', 12, 2)->default(0));
        $this->addColumn('order_items', 'line_total', fn (Blueprint $t) => $t->decimal('line_total', 12, 2)->default(0));
        $this->addColumn('order_items', 'discount_amount', fn (Blueprint $t) => $t->decimal('discount_amount', 12, 2)->default(0));
        $this->addColumn('order_items', 'buyer_fee_amount', fn (Blueprint $t) => $t->decimal('buyer_fee_amount', 12, 2)->default(0));
        $this->addColumn('order_items', 'seller_fee_amount', fn (Blueprint $t) => $t->decimal('seller_fee_amount', 12, 2)->default(0));
        $this->addColumn('order_items', 'tax_amount', fn (Blueprint $t) => $t->decimal('tax_amount', 12, 2)->default(0));
        $this->addColumn('order_items', 'seller_payout_amount', fn (Blueprint $t) => $t->decimal('seller_payout_amount', 12, 2)->default(0));

        $this->addForeign('order_items', ['product_variation_id'], 'product_variations', ['id'], 'set null');

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasIndex('order_items', 'order_items_vendor_created_index')) {
                $table->index(['vendor_id', 'created_at'], 'order_items_vendor_created_index');
            }
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type');
            $table->text('description')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'id'], 'order_events_order_id_index');
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('checkout_id')->nullable()->constrained('checkouts')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('gateway');
            $table->string('gateway_order_id')->nullable();
            $table->string('gateway_payment_id')->nullable();
            $table->string('gateway_signature')->nullable();
            $table->string('method')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('currency', 3)->default('INR');
            $table->enum('status', ['created', 'authorized', 'captured', 'failed', 'refunded', 'partially_refunded'])->default('created');
            $table->json('payload')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamps();

            $table->index(['gateway_payment_id'], 'payment_transactions_gateway_payment_index');
            $table->index(['user_id', 'created_at'], 'payment_transactions_user_created_index');
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->foreignId('payment_transaction_id')->nullable()->constrained('payment_transactions')->nullOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 12, 2)->default(0);
            $table->text('reason')->nullable();
            $table->enum('status', ['requested', 'approved', 'rejected', 'processing', 'completed', 'failed'])->default('requested');
            $table->string('gateway_refund_id')->nullable();
            $table->text('resolution')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status'], 'refunds_order_status_index');
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('raised_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('against_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type')->default('order');
            $table->text('description');
            $table->enum('status', ['open', 'under_review', 'resolved', 'escalated'])->default('open');
            $table->text('resolution')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'disputes_status_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disputes');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('order_events');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex('order_items_vendor_created_index');
            $table->dropConstrainedForeignId('product_variation_id');
            $table->dropColumn([
                'product_name', 'variation_name', 'image', 'unit_price', 'line_total',
                'discount_amount', 'buyer_fee_amount', 'seller_fee_amount', 'tax_amount',
                'seller_payout_amount',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_seller_status_index');
            $table->dropIndex('orders_buyer_status_index');
            $table->dropIndex('orders_settlement_index');
            $table->dropConstrainedForeignId('checkout_id');
            $table->dropConstrainedForeignId('seller_id');
            $table->dropColumn([
                'order_number', 'subtotal', 'discount_amount', 'shipping_amount',
                'buyer_fee_amount', 'seller_fee_amount', 'tax_amount', 'seller_payout_amount',
                'payment_reference', 'gateway', 'address_snapshot', 'payment_payload',
                'carrier', 'tracking_number', 'tracking_url', 'accepted_at', 'rejected_at',
                'rejection_reason', 'shipped_at', 'delivered_at', 'cancelled_at',
                'cancelled_by', 'cancel_reason', 'settlement_status', 'settlement_due_at',
                'settled_at', 'return_requested_at', 'return_reason', 'refunded_amount',
                'refunded_at', 'notes',
            ]);
        });

        DB::statement('ALTER TABLE `orders` DROP INDEX `orders_order_number_unique`');
        DB::statement(
            "ALTER TABLE `orders` MODIFY `status` ENUM('pending','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending'"
        );
        DB::statement(
            "ALTER TABLE `orders` MODIFY `payment_status` ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending'"
        );

        Schema::table('coupon_redemptions', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
            $table->dropForeign(['checkout_id']);
            $table->dropColumn(['order_id', 'checkout_id']);
        });

        Schema::dropIfExists('checkouts');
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
