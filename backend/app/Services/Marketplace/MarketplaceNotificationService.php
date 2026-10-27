<?php

namespace App\Services\Marketplace;

use App\Models\User;
use App\Notifications\MarketplaceNotification;
use Illuminate\Support\Facades\Log;

/**
 * Sends the transactional notifications of the marketplace.
 *
 * The database channel is always used so the app can show the notification.
 * Mail and WhatsApp are switched on through config/marketplace.php.
 */
class MarketplaceNotificationService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function send(User $user, string $type, string $title, string $body, array $data = []): void
    {
        if (! $user) {
            return;
        }

        $sendMail = (bool) config('marketplace.notifications.send_mail', true);

        try {
            $user->notify(new MarketplaceNotification($type, $title, $body, $data, $sendMail));
        } catch (\Throwable $e) {
            // A failing notification must never break the order flow.
            Log::error('Marketplace notification failed: '.$e->getMessage(), [
                'user_id' => $user->getKey(),
                'type' => $type,
            ]);
        }
    }

    /**
     * Notify a buyer about one of their orders.
     *
     * @param  array<string, mixed>  $data
     */
    public function orderUpdated(User $user, string $title, string $body, array $data = []): void
    {
        $this->send($user, 'marketplace.order', $title, $body, $data);
    }

    /**
     * Notify a seller about one of their orders.
     *
     * @param  array<string, mixed>  $data
     */
    public function saleUpdated(User $user, string $title, string $body, array $data = []): void
    {
        $this->send($user, 'marketplace.sale', $title, $body, $data);
    }
}
