<?php

namespace App\Services\Marketplace;

use App\Exceptions\MarketplaceException;
use App\Models\PayoutAccount;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seller withdrawals.
 *
 * The amount is taken out of the available balance when the seller requests
 * it and given back when the request is rejected or fails. A completed
 * withdrawal is booked on the withdrawn bucket.
 */
class WithdrawalService
{
    public function __construct(private readonly WalletService $wallet) {}

    /**
     * Request a withdrawal.
     */
    public function request(User $seller, float $amount, string $method, ?int $payoutAccountId = null): Withdrawal
    {
        $amount = round($amount, 2);

        if ($amount <= 0) {
            throw MarketplaceException::make('The withdrawal amount must be greater than zero.');
        }

        $minimum = (float) config('marketplace.withdrawal.min_amount', 0);
        $maximum = (float) config('marketplace.withdrawal.max_amount', 0);

        if ($minimum > 0 && $amount < $minimum) {
            throw MarketplaceException::make("The minimum withdrawal amount is {$minimum}.", [
                'min_amount' => $minimum,
            ]);
        }

        if ($maximum > 0 && $amount > $maximum) {
            throw MarketplaceException::make("The maximum withdrawal amount is {$maximum}.", [
                'max_amount' => $maximum,
            ]);
        }

        $payoutAccount = $this->resolvePayoutAccount($seller, $method, $payoutAccountId);

        $wallet = $this->wallet->account($seller);

        if ($wallet->status !== 'active') {
            throw MarketplaceException::make('Your wallet is not active.');
        }

        if ((float) $wallet->balance_available < $amount) {
            throw MarketplaceException::make('Your available balance is not sufficient.', [
                'available' => round((float) $wallet->balance_available, 2),
                'requested' => $amount,
            ]);
        }

        $withdrawal = DB::transaction(function () use ($seller, $amount, $method, $payoutAccount, $wallet) {
            $withdrawal = Withdrawal::create([
                'wallet_account_id' => $wallet->getKey(),
                'user_id' => $seller->getKey(),
                'payout_account_id' => $payoutAccount?->getKey(),
                'amount' => $amount,
                'currency' => $wallet->currency,
                'status' => 'pending',
                'method' => $method,
                'reference' => (string) Str::uuid(),
                'requested_at' => now(),
            ]);

            $this->wallet->debit(
                $seller,
                $amount,
                'withdrawal_debit',
                WalletService::BUCKET_AVAILABLE,
                'withdrawal',
                $withdrawal->getKey(),
                'Withdrawal '.$withdrawal->reference,
                ['reference' => $withdrawal->reference],
            );

            return $withdrawal;
        });

        return $withdrawal->refresh();
    }

    /**
     * Move a withdrawal into processing.
     */
    public function approve(Withdrawal $withdrawal, User $admin): Withdrawal
    {
        if ($withdrawal->status !== 'pending') {
            throw MarketplaceException::make('This withdrawal cannot be approved.', ['status' => $withdrawal->status]);
        }

        $withdrawal->update([
            'status' => 'processing',
            'processed_by' => $admin->getKey(),
            'processed_at' => now(),
        ]);

        return $withdrawal->refresh();
    }

    /**
     * Reject a withdrawal and give the money back to the seller.
     */
    public function reject(Withdrawal $withdrawal, User $admin, string $reason): Withdrawal
    {
        if (! in_array($withdrawal->status, ['pending', 'processing'], true)) {
            throw MarketplaceException::make('This withdrawal cannot be rejected.', ['status' => $withdrawal->status]);
        }

        DB::transaction(function () use ($withdrawal, $admin, $reason) {
            $withdrawal->update([
                'status' => 'rejected',
                'processed_by' => $admin->getKey(),
                'processed_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $this->reverse($withdrawal, $reason);
        });

        return $withdrawal->refresh();
    }

    /**
     * Mark a withdrawal as paid out.
     */
    public function complete(Withdrawal $withdrawal, ?string $gatewayReference = null): Withdrawal
    {
        if (! in_array($withdrawal->status, ['pending', 'processing'], true)) {
            throw MarketplaceException::make('This withdrawal cannot be completed.', ['status' => $withdrawal->status]);
        }

        DB::transaction(function () use ($withdrawal, $gatewayReference) {
            $withdrawal->update([
                'status' => 'completed',
                'gateway_reference' => $gatewayReference,
                'processed_at' => $withdrawal->processed_at ?: now(),
                'completed_at' => now(),
            ]);

            $seller = $withdrawal->user;

            if ($seller) {
                $this->wallet->credit(
                    $seller,
                    (float) $withdrawal->amount,
                    'payout',
                    WalletService::BUCKET_WITHDRAWN,
                    'withdrawal',
                    $withdrawal->getKey(),
                    'Payout '.$withdrawal->reference,
                    ['reference' => $withdrawal->reference],
                );
            }
        });

        return $withdrawal->refresh();
    }

    /**
     * Mark a withdrawal as failed and give the money back.
     */
    public function fail(Withdrawal $withdrawal, string $reason): Withdrawal
    {
        if (! in_array($withdrawal->status, ['pending', 'processing'], true)) {
            throw MarketplaceException::make('This withdrawal cannot be failed.', ['status' => $withdrawal->status]);
        }

        DB::transaction(function () use ($withdrawal, $reason) {
            $withdrawal->update([
                'status' => 'failed',
                'failure_reason' => $reason,
                'processed_at' => now(),
            ]);

            $this->reverse($withdrawal, $reason);
        });

        return $withdrawal->refresh();
    }

    /**
     * Give the money back to the available balance.
     */
    private function reverse(Withdrawal $withdrawal, string $reason): void
    {
        $seller = $withdrawal->user;

        if (! $seller) {
            return;
        }

        $this->wallet->credit(
            $seller,
            (float) $withdrawal->amount,
            'withdrawal_reversal',
            WalletService::BUCKET_AVAILABLE,
            'withdrawal',
            $withdrawal->getKey(),
            'Reversal of withdrawal '.$withdrawal->reference.': '.$reason,
            ['reference' => $withdrawal->reference],
        );
    }

    /**
     * Find the payout account the money is sent to.
     */
    private function resolvePayoutAccount(User $seller, string $method, ?int $payoutAccountId): ?PayoutAccount
    {
        $requiresVerified = (bool) config('marketplace.withdrawal.require_verified_payout_account', true);

        $query = PayoutAccount::query()->where('user_id', $seller->getKey());

        if ($payoutAccountId) {
            $account = $query->whereKey($payoutAccountId)->first();

            if (! $account) {
                throw MarketplaceException::make('This payout account does not exist.', ['payout_account_id' => $payoutAccountId], 404);
            }
        } else {
            $account = $query->where('is_primary', true)->first()
                ?: $query->latest('id')->first();
        }

        if (! $account) {
            if ($requiresVerified) {
                throw MarketplaceException::make('Add a payout account before requesting a withdrawal.');
            }

            return null;
        }

        if ($account->type !== $method) {
            throw MarketplaceException::make('The payout account does not match the withdrawal method.', [
                'method' => $method,
                'account_type' => $account->type,
            ]);
        }

        if ($requiresVerified && ! $account->is_verified) {
            throw MarketplaceException::make('Your payout account is not verified yet.', [
                'payout_account_id' => $account->getKey(),
            ]);
        }

        return $account;
    }
}
