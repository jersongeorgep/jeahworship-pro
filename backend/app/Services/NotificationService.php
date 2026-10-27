<?php

namespace App\Services;

use App\Models\CustomNotification;
use App\Models\User;
use App\Models\UserDevice;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function send(CustomNotification $notification)
    {
        if ($notification->status !== 'draft') {
            // proceed if scheduled and ready
        }

        $recipients = $this->getRecipients($notification);

        foreach ($recipients as $user) {
            if ($notification->send_email && $user->email) {
                try {
                    $this->sendEmail($user, $notification);
                    $this->log($notification, $user, 'mail', 'sent');
                } catch (\Exception $e) {
                    Log::error('Email notification failed: ' . $e->getMessage());
                    $this->log($notification, $user, 'mail', 'failed', $e->getMessage());
                }
            }

            if ($notification->send_push) {
                try {
                    $this->sendPush($user, $notification);
                    $this->log($notification, $user, 'push', 'sent');
                } catch (\Exception $e) {
                    Log::error('Push notification failed: ' . $e->getMessage());
                    $this->log($notification, $user, 'push', 'failed', $e->getMessage());
                }
            }

            if ($notification->send_sms) {
                try {
                    $this->sendSms($user, $notification);
                    $this->log($notification, $user, 'sms', 'sent');
                } catch (\Exception $e) {
                    Log::error('SMS notification failed: ' . $e->getMessage());
                    $this->log($notification, $user, 'sms', 'failed', $e->getMessage());
                }
            }
        }

        $notification->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        return true;
    }

    public function getRecipients(CustomNotification $notification)
    {
        if ($notification->target_audience === 'all') {
            return User::where('is_active', true)->get();
        }

        if ($notification->target_audience === 'specific' && $notification->recipients) {
            return User::whereIn('id', $notification->recipients)->where('is_active', true)->get();
        }

        if ($notification->target_audience === 'role' && $notification->target_filters) {
            $roles = $notification->target_filters['roles'] ?? [];
            if ($roles) {
                return User::role($roles)->where('is_active', true)->get();
            }
        }

        if ($notification->target_audience === 'center' && $notification->target_filters) {
            $centerIds = $notification->target_filters['center_ids'] ?? [];
            // Assuming relationship exists or stored in profile
            return User::whereHas('profile', function ($q) use ($centerIds) {
                $q->whereIn('center', $centerIds);
            })->where('is_active', true)->get();
        }

        if ($notification->target_audience === 'local' && $notification->target_filters) {
            $localIds = $notification->target_filters['local_ids'] ?? [];
            return User::whereHas('profile', function ($q) use ($localIds) {
                $q->whereIn('local', $localIds);
            })->where('is_active', true)->get();
        }

        return User::where('is_active', true)->get();
    }

    public function sendEmail(User $user, CustomNotification $notification)
    {
        $subject = $this->render($notification->subject ?: $this->getDefaultSubject($notification), $user, $notification);

        Mail::send(
            'emails.notification',
            $this->buildMailData($user, $notification, $subject),
            function ($message) use ($user, $subject) {
                $message->to($user->email)->subject($subject);
            }
        );
    }

    /**
     * Assemble the variables used by the flyer email template.
     */
    public function buildMailData(User $user, CustomNotification $notification, ?string $subject = null): array
    {
        $message = $notification->email_body
            ?: $notification->message
            ?: $notification->push_body
            ?: $notification->title
            ?: '';

        $header = $notification->subject ?: $notification->title ?: $this->getDefaultSubject($notification);

        return [
            'subject' => $subject ?? $header,
            'theme' => $this->themeForType($notification->type),
            'headline' => $this->headlineForType($notification->type),
            'eyebrow' => null,
            'familyName' => $user->profile->church_name ?? config('app.name'),
            'name' => $this->render($notification->title ?: '{name}', $user, $notification),
            'message' => $this->render($message, $user, $notification),
            'address' => $user->profile->present_address
                ?? $user->profile->place
                ?? config('app.name'),
            'photoUrl' => $notification->image_path
                ? url('storage/' . $notification->image_path)
                : null,
            'logoUrl' => $this->logoUrl(),
            'brandName' => config('app.name'),
            'footerNote' => config('app.name'),
        ];
    }

    private function themeForType(?string $type): string
    {
        return in_array($type, ['death', 'birthday', 'promotion', 'transfer', 'convention', 'general'], true)
            ? $type
            : 'general';
    }

    private function headlineForType(?string $type): string
    {
        return match ($type) {
            'death' => 'REST IN PEACE',
            'birthday' => 'HAPPY BIRTHDAY',
            'promotion' => 'PROMOTED & CELEBRATED',
            'transfer' => 'NEW ASSIGNMENT',
            'convention' => 'CONVENTION',
            default => 'ANNOUNCEMENT',
        };
    }

    private function logoUrl(): ?string
    {
        $path = public_path('images/logo-color.png');

        return is_file($path) ? url('images/logo-color.png') : null;
    }

    public function sendPush(User $user, CustomNotification $notification)
    {
        $body = $this->render($notification->push_body ?: $notification->message ?: $notification->title ?: '', $user, $notification);

        $tokens = $user->deviceTokens()->toArray();
        if (empty($tokens)) {
            Log::info("No device tokens for user {$user->id}");
            return false;
        }

        // Placeholder for FCM/FCM-like push - can integrate later
        Log::info("Push notification sent to user {$user->id} with " . count($tokens) . ' devices: ' . $body);
        return true;
    }

    public function sendSms(User $user, CustomNotification $notification)
    {
        $body = $this->render($notification->sms_body ?: $notification->message ?: $notification->title ?: '', $user, $notification);

        // Placeholder for SMS gateway integration - can integrate later
        Log::info("SMS notification for user {$user->id}: " . $body);
        return true;
    }

    /**
     * Replace template placeholders with per-recipient values.
     */
    public function render(?string $text, User $user, CustomNotification $notification): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        return strtr($text, [
            '{name}' => $user->name,
            '{title}' => (string) $notification->title,
            '{message}' => (string) $notification->message,
            '{date}' => ($notification->sent_at ?? now())->format('F j, Y'),
            '{type}' => ucfirst($notification->type),
        ]);
    }

    public function log(CustomNotification $notification, User $user, string $channel, string $status, ?string $response = null)
    {
        NotificationLog::create([
            'custom_notification_id' => $notification->id,
            'user_id' => $user->id,
            'channel' => $channel,
            'status' => $status,
            'response' => $response,
        ]);
    }

    public function getDefaultSubject(CustomNotification $notification)
    {
        if ($notification->type === 'death') {
            return 'Condolences - Death Announcement';
        } elseif ($notification->type === 'birthday') {
            return 'Happy Birthday';
        } elseif ($notification->type === 'promotion') {
            return 'Promotion Announcement';
        } elseif ($notification->type === 'transfer') {
            return 'Transfer Announcement';
        } elseif ($notification->type === 'convention') {
            return 'Convention Announcement';
        }
        return 'Notification';
    }
}
