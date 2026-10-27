<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seller earnings, the auditable wallet ledger, payout destinations and
     * the withdrawal requests.
     *
     * Balances are split into a pending bucket (money from a sale that has
     * not settled yet) and an available bucket (money the seller may
     * withdraw). Every balance change is written to wallet_transactions so
     * the ledger can be replayed and audited.
     */
    public function up(): void
    {
        $this->createTable('wallet_accounts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('currency', 3)->default('INR');
            $table->decimal('balance_available', 14, 2)->default(0);
            $table->decimal('balance_pending', 14, 2)->default(0);
            $table->decimal('balance_withdrawn', 14, 2)->default(0);
            $table->decimal('total_earned', 14, 2)->default(0);
            $table->decimal('total_fees', 14, 2)->default(0);
            $table->decimal('total_refunded', 14, 2)->default(0);
            $table->enum('status', ['active', 'frozen', 'closed'])->default('active');
            $table->text('frozen_reason')->nullable();
            $table->timestamp('last_transaction_at')->nullable();
            $table->timestamps();
        });

        $this->createTable('wallet_transactions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('wallet_account_id')->constrained('wallet_accounts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', [
                'sale_credit', 'seller_fee', 'buyer_fee', 'refund_debit', 'settlement_release',
                'withdrawal_debit', 'withdrawal_reversal', 'adjustment_credit', 'adjustment_debit',
                'chargeback_debit', 'payout',
            ])->index();
            $table->enum('direction', ['credit', 'debit'])->index();
            $table->enum('bucket', ['pending', 'available', 'withdrawn'])->index();
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('currency', 3)->default('INR');
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('description')->nullable();
            $table->json('meta')->nullable();
            $table->decimal('balance_available_after', 14, 2)->default(0);
            $table->decimal('balance_pending_after', 14, 2)->default(0);
            $table->timestamp('created_at')->nullable();

            $table->index(['wallet_account_id', 'id'], 'wallet_transactions_wallet_id_index');
            $table->index(['reference_type', 'reference_id'], 'wallet_transactions_reference_index');
        });

        $this->createTable('payout_accounts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['bank', 'upi'])->index();
            $table->string('account_holder_name');
            $table->string('bank_name')->nullable();
            // The account number is encrypted at rest; only the last four
            // digits are kept in clear so a reviewer can identify it.
            $table->text('account_number_encrypted')->nullable();
            $table->string('account_number_last4', 4)->nullable();
            $table->string('ifsc', 20)->nullable();
            $table->string('upi_id')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type'], 'payout_accounts_user_type_index');
        });

        $this->createTable('withdrawals', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('wallet_account_id')->constrained('wallet_accounts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('payout_account_id')->nullable()->constrained('payout_accounts')->nullOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('currency', 3)->default('INR');
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'rejected'])->default('pending');
            $table->enum('method', ['bank', 'upi'])->default('bank');
            $table->string('reference')->unique();
            $table->string('gateway_reference')->nullable();
            $table->text('failure_reason')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status'], 'withdrawals_user_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('payout_accounts');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallet_accounts');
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
