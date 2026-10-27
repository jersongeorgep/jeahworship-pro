<?php

namespace App\Http\Controllers\Admin\Api\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\PayoutAccount;
use App\Models\Withdrawal;
use App\Services\Marketplace\WithdrawalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WithdrawalController extends Controller
{
    public function __construct(private readonly WithdrawalService $withdrawals) {}

    /**
     * GET /api/admin/v1/marketplace/withdrawals
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:32',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $withdrawals = Withdrawal::query()
            ->with(['user', 'payoutAccount'])
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where('reference', 'like', "%{$search}%"))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        $withdrawals->setCollection($withdrawals->getCollection()->map(fn (Withdrawal $withdrawal) => [
            'id' => $withdrawal->id,
            'reference' => $withdrawal->reference,
            'amount' => (float) $withdrawal->amount,
            'currency' => $withdrawal->currency,
            'status' => $withdrawal->status,
            'method' => $withdrawal->method,
            'seller' => $withdrawal->user ? [
                'id' => $withdrawal->user->id,
                'name' => $withdrawal->user->name,
                'email' => $withdrawal->user->email,
            ] : null,
            'payout_account' => $withdrawal->payoutAccount ? [
                'id' => $withdrawal->payoutAccount->id,
                'type' => $withdrawal->payoutAccount->type,
                'account_holder_name' => $withdrawal->payoutAccount->account_holder_name,
                'account_number_last4' => $withdrawal->payoutAccount->account_number_last4,
                'ifsc' => $withdrawal->payoutAccount->ifsc,
                'upi_id' => $withdrawal->payoutAccount->upi_id,
            ] : null,
            'requested_at' => $withdrawal->requested_at?->toIso8601String(),
            'processed_at' => $withdrawal->processed_at?->toIso8601String(),
            'completed_at' => $withdrawal->completed_at?->toIso8601String(),
        ])->values());

        return response()->json($withdrawals);
    }

    /**
     * POST /api/admin/v1/marketplace/withdrawals/{withdrawal}/approve
     */
    public function approve(Request $request, Withdrawal $withdrawal): JsonResponse
    {
        $this->withdrawals->approve($withdrawal, $request->user());

        return response()->json(['withdrawal' => $withdrawal->refresh()]);
    }

    /**
     * POST /api/admin/v1/marketplace/withdrawals/{withdrawal}/reject
     */
    public function reject(Request $request, Withdrawal $withdrawal): JsonResponse
    {
        $data = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $this->withdrawals->reject($withdrawal, $request->user(), $data['reason']);

        return response()->json(['withdrawal' => $withdrawal->refresh()]);
    }

    /**
     * POST /api/admin/v1/marketplace/withdrawals/{withdrawal}/complete
     */
    public function complete(Request $request, Withdrawal $withdrawal): JsonResponse
    {
        $data = $request->validate([
            'gateway_reference' => 'nullable|string|max:120',
        ]);

        $this->withdrawals->complete($withdrawal, $data['gateway_reference'] ?? null);

        return response()->json(['withdrawal' => $withdrawal->refresh()]);
    }

    /**
     * GET /api/admin/v1/marketplace/payout-accounts
     */
    public function payoutAccounts(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => 'nullable|string|max:32',
            'user_id' => 'nullable|integer|exists:users,id',
        ]);

        $accounts = PayoutAccount::query()
            ->with('user')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['user_id'] ?? null, fn ($q, $userId) => $q->where('user_id', $userId))
            ->latest('id')
            ->paginate((int) $request->integer('per_page', 15))
            ->withQueryString();

        $accounts->setCollection($accounts->getCollection()->map(fn (PayoutAccount $account) => [
            'id' => $account->id,
            'user_id' => $account->user_id,
            'type' => $account->type,
            'account_holder_name' => $account->account_holder_name,
            'bank_name' => $account->bank_name,
            'account_number_last4' => $account->account_number_last4,
            'ifsc' => $account->ifsc,
            'upi_id' => $account->upi_id,
            'is_primary' => (bool) $account->is_primary,
            'is_verified' => (bool) $account->is_verified,
            'status' => $account->status,
            'seller' => $account->user ? [
                'id' => $account->user->id,
                'name' => $account->user->name,
                'email' => $account->user->email,
            ] : null,
        ])->values());

        return response()->json($accounts);
    }

    /**
     * POST /api/admin/v1/marketplace/payout-accounts/{payoutAccount}/verify
     */
    public function verifyPayoutAccount(Request $request, PayoutAccount $payoutAccount): JsonResponse
    {
        $payoutAccount->forceFill([
            'is_verified' => true,
            'verified_at' => now(),
            'status' => 'verified',
            'rejection_reason' => null,
        ])->save();

        return response()->json(['payout_account' => $payoutAccount->refresh()]);
    }
}
