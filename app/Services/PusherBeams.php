<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Pusher\PushNotifications\PushNotifications;
use Throwable;

class PusherBeams
{
    public function isConfigured(): bool
    {
        $instanceId = trim((string) config('services.pusher_beams.instance_id'));
        $secretKey = trim((string) config('services.pusher_beams.secret_key'));

        return $instanceId !== ''
            && $secretKey !== ''
            && strlen($secretKey) >= 32;
    }

    /**
     * @return array{token: string}
     */
    public function generateToken(string $userId): array
    {
        return $this->client()->generateToken($userId);
    }

    public function notifyAdminsAboutOrderReceived(Order $order): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $userIds = $order->seller_id
            ? User::query()->whereKey($order->seller_id)->pluck('id')->map(fn ($id): string => (string) $id)->all()
            : User::role('admin')->pluck('id')->map(fn ($id): string => (string) $id)->all();
        if ($userIds === []) {
            Log::warning('New order push notification was not sent because no admin recipients were found.', [
                'order' => $order->order_number,
            ]);

            return;
        }

        try {
            $this->client()->publishToUsers($userIds, [
                'web' => [
                    'notification' => [
                        'title' => config('app.name'),
                        'body' => "Order received: {$order->order_number} · RM ".number_format((float) $order->total, 2),
                        'icon' => asset('images/tsiahjiuzhi-logo.svg'),
                        'deep_link' => route('admin.orders'),
                        'hide_notification_if_site_has_focus' => true,
                    ],
                ],
            ]);
        } catch (Throwable $exception) {
            Log::error('Unable to send a Beams notification for a new order.', [
                'order' => $order->order_number,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function sendTestNotificationToUser(string $userId): void
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Pusher Beams is not configured.');
        }

        $this->client()->publishToUsers([$userId], [
            'web' => [
                'notification' => [
                    'title' => 'Pusher Beams test',
                    'body' => 'Browser push notifications are working.',
                    'icon' => asset('images/tsiahjiuzhi-logo.svg'),
                    'deep_link' => route('admin.notifications.test'),
                ],
            ],
        ]);
    }

    private function client(): PushNotifications
    {
        return new PushNotifications([
            'instanceId' => config('services.pusher_beams.instance_id'),
            'secretKey' => config('services.pusher_beams.secret_key'),
        ]);
    }
}
