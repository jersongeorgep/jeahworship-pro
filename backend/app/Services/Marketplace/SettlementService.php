<?php

namespace App\Services\Marketplace;

use App\Models\Order;
use App\Models\User;
use App\Services\Marketplace\Data\FeeBreakdown;

/**
 * Moves the earnings of a delivered order from the pending bucket to the
 * available bucket of the seller wallet.
 */
class SettlementService
{
    public function __construct(private readonly WalletService $wallet) {}

    /**
     * Book the moment the earnings of a delivered order become available.
     */
    public function scheduleRelease(Order $order): void
    {
        if (! $order->isPaid()) {
            return;
        }

        $days = (int) config('marketplace.settlement.release_delay_days', 3);
        $reference = $order->delivered_at ?: now();

        $order->update([
            'settlement_status' => Order::SETTLEMENT_PENDING,
            'settlement_due_at' => $reference->copy()->addDays($days),
        ]);
    }

    /**
     * Release the earnings of an order right away.
     */
    public function release(Order $order): bool
    {
        if (! $order->isPaid()) {
            return false;
        }

        if ($order->settlement_status === Order::SETTLEMENT_SETTLED) {
            return false;
        }

        $seller = $order->seller;

        if (! $seller) {
            return false;
        }

        $amount = (float) $order->seller_payout_amount;

        if ($amount <= 0) {
            $order->update(['settlement_status' => Order::SETTLEMENT_SETTLED, 'settled_at' => now()]);

            return false;
        }

        $bucket = $order->settlement_status === Order::SETTLEMENT_AVAILABLE
            ? WalletService::BUCKET_AVAILABLE
            : WalletService::BUCKET_PENDING;

        $this->wallet->transfer(
            $seller,
            $amount,
            $bucket,
            WalletService::BUCKET_AVAILABLE,
            'settlement_release',
            'order',
            $order->getKey(),
            'Settlement for order '.$order->order_number,
            ['order_number' => $order->order_number],
        );

        $order->update([
            'settlement_status' => Order::SETTLEMENT_SETTLED,
            'settled_at' => now(),
        ]);

        return true;
    }

    /**
     * Release every order whose settlement date has passed.
     */
    public function releaseDue(): int
    {
        if (! config('marketplace.settlement.auto_release', true)) {
            return 0;
        }

        $orders = Order::query()
            ->where('settlement_status', Order::SETTLEMENT_PENDING)
            ->whereNotNull('settlement_due_at')
            ->where('settlement_due_at', '<=', now())
            ->with('seller')
            ->get();

        $released = 0;

        foreach ($orders as $order) {
            if ($this->release($order)) {
                $released++;
            }
        }

        return $released;
    }
}
