<?php

namespace App\Services\Marketplace;

use App\Exceptions\MarketplaceException;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The seller wallet.
 *
 * Earnings live in three buckets:
 *  - pending   : money from a sale that is not settled yet
 *  - available : money the seller may withdraw
 *  - withdrawn : money that already left the wallet
 *
 * Every movement is written to the wallet_transactions ledger so the balance
 * can be replayed and audited.
 */
class WalletService
{
    public const BUCKET_PENDING = 'pending';

    public const BUCKET_AVAILABLE = 'available';

    public const BUCKET_WITHDRAWN = 'withdrawn';

    /**
     * The wallet of a user, created on first use.
     */
    public function account(User $user): WalletAccount
    {
        return WalletAccount::query()->firstOrCreate(
            ['user_id' => $user->getKey()],
            [
                'currency' => (string) config('marketplace.currency', 'INR'),
                'status' => 'active',
            ],
        );
    }

    /**
     * Add money to a bucket.
     *
     * @param  array<string, mixed>  $meta
     */
    public function credit(
        User $user,
        float $amount,
        string $type,
        string $bucket = self::BUCKET_AVAILABLE,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $description = null,
        array $meta = []
    ): WalletTransaction {
        return $this->move($user, $amount, $type, $bucket, 'credit', $referenceType, $referenceId, $description, $meta);
    }

    /**
     * Take money out of a bucket.
     *
     * @param  array<string, mixed>  $meta
     */
    public function debit(
        User $user,
        float $amount,
        string $type,
        string $bucket = self::BUCKET_AVAILABLE,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $description = null,
        array $meta = []
    ): WalletTransaction {
        return $this->move($user, $amount, $type, $bucket, 'debit', $referenceType, $referenceId, $description, $meta);
    }

    /**
     * Move money from one bucket to another, e.g. pending to available when
     * an order is settled.
     *
     * @param  array<string, mixed>  $meta
     */
    public function transfer(
        User $user,
        float $amount,
        string $fromBucket,
        string $toBucket,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $description = null,
        array $meta = []
    ): WalletTransaction {
        if ($amount <= 0) {
            throw MarketplaceException::make('The amount must be greater than zero.');
        }

        $group = (string) Str::uuid();

        return DB::transaction(function () use ($user, $amount, $fromBucket, $toBucket, $type, $referenceType, $referenceId, $description, $meta, $group) {
            $this->debit($user, $amount, $type, $fromBucket, $referenceType, $referenceId, $description, $meta + ['transfer_group' => $group]);

            return $this->credit($user, $amount, $type, $toBucket, $referenceType, $referenceId, $description, $meta + ['transfer_group' => $group]);
        });
    }

    /**
     * The money a seller may withdraw right now.
     */
    public function withdrawable(User $user): float
    {
        return $this->account($user)->withdrawableAmount();
    }

    /**
     * Apply a movement to the wallet and record it in the ledger.
     *
     * @param  array<string, mixed>  $meta
     */
    private function move(
        User $user,
        float $amount,
        string $type,
        string $bucket,
        string $direction,
        ?string $referenceType,
        ?int $referenceId,
        ?string $description,
        array $meta
    ): WalletTransaction {
        $amount = round($amount, 2);

        if ($amount <= 0) {
            throw MarketplaceException::make('The amount must be greater than zero.');
        }

        if (! in_array($bucket, [self::BUCKET_PENDING, self::BUCKET_AVAILABLE, self::BUCKET_WITHDRAWN], true)) {
            throw MarketplaceException::make("Unknown wallet bucket [{$bucket}].");
        }

        return DB::transaction(function () use ($user, $amount, $type, $bucket, $direction, $referenceType, $referenceId, $description, $meta) {
            $account = WalletAccount::query()
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if (! $account) {
                $account = $this->account($user);

                $account = WalletAccount::query()
                    ->where('user_id', $user->getKey())
                    ->lockForUpdate()
                    ->first();
            }

            if ($account->status !== 'active') {
                throw MarketplaceException::make('This wallet is not active.');
            }

            $available = (float) $account->balance_available;
            $pending = (float) $account->balance_pending;
            $withdrawn = (float) $account->balance_withdrawn;

            if ($direction === 'debit') {
                if ($bucket === self::BUCKET_AVAILABLE && $available < $amount) {
                    throw MarketplaceException::make('Your available balance is not sufficient.', [
                        'available' => round($available, 2),
                        'requested' => $amount,
                    ]);
                }

                if ($bucket === self::BUCKET_PENDING && $pending < $amount) {
                    throw MarketplaceException::make('Your pending balance is not sufficient.', [
                        'pending' => round($pending, 2),
                        'requested' => $amount,
                    ]);
                }

                if ($bucket === self::BUCKET_WITHDRAWN && $withdrawn < $amount) {
                    throw MarketplaceException::make('Your withdrawn balance is not sufficient.', [
                        'withdrawn' => round($withdrawn, 2),
                        'requested' => $amount,
                    ]);
                }
            }

            $signed = $direction === 'credit' ? $amount : -$amount;

            match ($bucket) {
                self::BUCKET_AVAILABLE => $available += $signed,
                self::BUCKET_PENDING => $pending += $signed,
                self::BUCKET_WITHDRAWN => $withdrawn += $signed,
            };

            $attributes = [
                'balance_available' => round($available, 2),
                'balance_pending' => round($pending, 2),
                'balance_withdrawn' => round($withdrawn, 2),
                'last_transaction_at' => now(),
            ];

            if ($type === 'sale_credit') {
                $attributes['total_earned'] = round((float) $account->total_earned + $amount, 2);
            }

            if ($type === 'seller_fee') {
                $attributes['total_fees'] = round((float) $account->total_fees + $amount, 2);
            }

            if (in_array($type, ['refund_debit', 'chargeback_debit'], true)) {
                $attributes['total_refunded'] = round((float) $account->total_refunded + $amount, 2);
            }

            $account->update($attributes);

            return WalletTransaction::create([
                'wallet_account_id' => $account->getKey(),
                'user_id' => $user->getKey(),
                'type' => $type,
                'direction' => $direction,
                'bucket' => $bucket,
                'amount' => $amount,
                'currency' => $account->currency,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
                'meta' => $meta ?: null,
                'balance_available_after' => round($available, 2),
                'balance_pending_after' => round($pending, 2),
            ]);
        });
    }
}
