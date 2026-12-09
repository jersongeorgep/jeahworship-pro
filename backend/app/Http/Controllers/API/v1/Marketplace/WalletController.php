<?php

namespace App\Http\Controllers\API\v1\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\PayoutAccount;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use App\Services\Marketplace\WalletService;
use App\Services\Marketplace\WithdrawalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class WalletController extends Controller
{
    public function __construct(
        private readonly WalletService $wallet,
        private readonly WithdrawalService $withdrawals,
    ) {}

    /**
     * GET /api/v1/marketplace/wallet
     */
    public function show(Request $request): JsonResponse
    {
        $account = $this->wallet->account($request->user());

        return response()->json([
            'wallet' => [
                'currency' => $account->currency,
                'balance_available' => (float) $account->balance_available,
                'balance_pending' => (float) $account->balance_pending,
                'balance_withdrawn' => (float) $account->balance_withdrawn,
                'total_earned' => (float) $account->total_earned,
                'total_fees' => (float) $account->total_fees,
                'total_refunded' => (float) $account->total_refunded,
                'status' => $account->status,
                'withdrawable' => $account->withdrawableAmount(),
                'min_withdrawal' => (float) config('marketplace.withdrawal.min_amount', 0),
                'max_withdrawal' => (float) config('marketplace.withdrawal.max_amount', 0),
            ],
        ]);
    }

    /**
     * GET /api/v1/marketplace/wallet/transactions — the wallet ledger.
     */
    public function transactions(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'type' => 'nullable|string|max:32',
            'bucket' => 'nullable|string|in:pending,available,withdrawn',
            'per_page' => 'nullable|integer|min:1|max:60',
        ]);

        $account = $this->wallet->account($request->user());

        $transactions = WalletTransaction::query()
            ->where('wallet_account_id', $account->getKey())
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['bucket'] ?? null, fn ($q, $bucket) => $q->where('bucket', $bucket))
            ->latest('id')
            ->paginate((int) ($filters['per_page'] ?? 20))
            ->withQueryString();

        $transactions->setCollection($transactions->getCollection()->map(fn (WalletTransaction $transaction) => [
            'id' => $transaction->id,
            'type' => $transaction->type,
            'direction' => $transaction->direction,
            'bucket' => $transaction->bucket,
            'amount' => (float) $transaction->amount,
            'currency' => $transaction->currency,
            'description' => $transaction->description,
            'reference_type' => $transaction->reference_type,
            'reference_id' => $transaction->reference_id,
            'balance_available_after' => (float) $transaction->balance_available_after,
            'balance_pending_after' => (float) $transaction->balance_pending_after,
            'created_at' => $transaction->created_at?->toIso8601String(),
        ])->values());

        return response()->json($transactions);
    }

    /**
     * GET /api/v1/marketplace/payout-accounts
     */
    public function payoutAccounts(Request $request): JsonResponse
    {
        $accounts = PayoutAccount::query()
            ->where('user_id', $request->user()->getKey())
            ->latest('id')
            ->get()
            ->map(fn (PayoutAccount $account) => [
                'id' => $account->id,
                'type' => $account->type,
                'account_holder_name' => $account->account_holder_name,
                'bank_name' => $account->bank_name,
                'account_number_last4' => $account->account_number_last4,
                'ifsc' => $account->ifsc,
                'upi_id' => $account->upi_id,
                'is_primary' => (bool) $account->is_primary,
                'is_verified' => (bool) $account->is_verified,
                'status' => $account->status,
                'rejection_reason' => $account->rejection_reason,
                'created_at' => $account->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $accounts]);
    }

    /**
     * POST /api/v1/marketplace/payout-accounts
     */
    public function storePayoutAccount(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => 'required|string|in:bank,upi',
            'account_holder_name' => 'required|string|max:120',
            'bank_name' => 'required_if:type,bank|nullable|string|max:120',
            'account_number' => 'required_if:type,bank|nullable|string|max:32',
            'ifsc' => 'required_if:type,bank|nullable|string|max:20',
            'upi_id' => 'required_if:type,upi|nullable|string|max:120',
            'is_primary' => 'nullable|boolean',
        ]);

        $account = PayoutAccount::query()->updateOrCreate(
            [
                'user_id' => $request->user()->getKey(),
                'type' => $data['type'],
            ],
            [
                'account_holder_name' => $data['account_holder_name'],
                'bank_name' => $data['bank_name'] ?? null,
                'account_number_encrypted' => isset($data['account_number'])
                    ? Crypt::encryptString($data['account_number'])
                    : null,
                'account_number_last4' => isset($data['account_number'])
                    ? substr($data['account_number'], -4)
                    : null,
                'ifsc' => $data['ifsc'] ?? null,
                'upi_id' => $data['upi_id'] ?? null,
                'is_primary' => (bool) ($data['is_primary'] ?? false),
                'is_verified' => false,
                'verified_at' => null,
                'status' => 'pending',
                'rejection_reason' => null,
            ],
        );

        return response()->json([
            'payout_account' => [
                'id' => $account->id,
                'type' => $account->type,
                'account_holder_name' => $account->account_holder_name,
                'account_number_last4' => $account->account_number_last4,
                'ifsc' => $account->ifsc,
                'upi_id' => $account->upi_id,
                'is_primary' => (bool) $account->is_primary,
                'is_verified' => (bool) $account->is_verified,
                'status' => $account->status,
            ],
        ], 201);
    }

    /**
     * DELETE /api/v1/marketplace/payout-accounts/{payoutAccount}
     */
    public function destroyPayoutAccount(Request $request, PayoutAccount $payoutAccount): JsonResponse
    {
        abort_unless((int) $payoutAccount->user_id === (int) $request->user()->getKey(), 403);

        $payoutAccount->delete();

        return response()->json(['message' => 'The payout account was removed.']);
    }

    /**
     * GET /api/v1/marketplace/withdrawals
     */
    public function withdrawals(Request $request): JsonResponse
    {
        $withdrawals = Withdrawal::query()
            ->where('user_id', $request->user()->getKey())
            ->latest('id')
            ->paginate((int) $request->integer('per_page', 20))
            ->withQueryString();

        $withdrawals->setCollection($withdrawals->getCollection()->map(fn (Withdrawal $withdrawal) => [
            'id' => $withdrawal->id,
            'reference' => $withdrawal->reference,
            'amount' => (float) $withdrawal->amount,
            'currency' => $withdrawal->currency,
            'status' => $withdrawal->status,
            'method' => $withdrawal->method,
            'gateway_reference' => $withdrawal->gateway_reference,
            'failure_reason' => $withdrawal->failure_reason,
            'rejection_reason' => $withdrawal->rejection_reason,
            'requested_at' => $withdrawal->requested_at?->toIso8601String(),
            'processed_at' => $withdrawal->processed_at?->toIso8601String(),
            'completed_at' => $withdrawal->completed_at?->toIso8601String(),
        ])->values());

        return response()->json($withdrawals);
    }

    /**
     * POST /api/v1/marketplace/withdrawals
     */
    public function storeWithdrawal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1',
            'method' => 'required|string|in:bank,upi',
            'payout_account_id' => 'nullable|integer|exists:payout_accounts,id',
        ]);

        $withdrawal = $this->withdrawals->request(
            $request->user(),
            (float) $data['amount'],
            $data['method'],
            isset($data['payout_account_id']) ? (int) $data['payout_account_id'] : null,
        );

        return response()->json([
            'withdrawal' => [
                'id' => $withdrawal->id,
                'reference' => $withdrawal->reference,
                'amount' => (float) $withdrawal->amount,
                'currency' => $withdrawal->currency,
                'status' => $withdrawal->status,
                'method' => $withdrawal->method,
                'requested_at' => $withdrawal->requested_at?->toIso8601String(),
            ],
        ], 201);
    }
}
