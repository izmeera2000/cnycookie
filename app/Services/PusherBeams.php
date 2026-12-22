<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
        $this->checkUserId($userId);

        $instanceId = trim((string) config('services.pusher_beams.instance_id'));
        $secretKey = trim((string) config('services.pusher_beams.secret_key'));
        $header = $this->base64UrlEncode(json_encode([
            'typ' => 'JWT',
            'alg' => 'HS256',
        ], JSON_UNESCAPED_SLASHES));
        $payload = $this->base64UrlEncode(json_encode([
            'iss' => "https://{$instanceId}.pushnotifications.pusher.com",
            'sub' => $userId,
            'exp' => time() + 86400,
        ], JSON_UNESCAPED_SLASHES));
        $signature = $this->base64UrlEncode(hash_hmac('sha256', "{$header}.{$payload}", $secretKey, true));

        return ['token' => "{$header}.{$payload}.{$signature}"];
    }

    public function notifyAdminsAboutOrderReceived(Order $order): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $this->notifyAdmins($order, 'order_received');
    }

    public function notifyAdminsAboutPaymentConfirmed(Order $order): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $this->notifyAdmins($order, 'payment_confirmed');
    }

    private function notifyAdmins(Order $order, string $notificationType): void
    {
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
            $this->publishToUsers($userIds, [
                'web' => [
                    'notification' => [
                        'title' => $notificationType === 'payment_confirmed' ? 'Payment confirmed' : config('app.name'),
                        'body' => $notificationType === 'payment_confirmed'
                            ? "Payment confirmed: {$order->order_number} · RM ".number_format((float) $order->total, 2)
                            : "Order received: {$order->order_number} · RM ".number_format((float) $order->total, 2),
                        'icon' => asset('images/newlogo.jpeg'),
                        'deep_link' => route('admin.orders'),
                        'hide_notification_if_site_has_focus' => true,
                    ],
                    'data' => [
                        'order_number' => $order->order_number,
                        'customer_name' => $order->customer_name,
                        'total' => (string) $order->total,
                        'created_at' => $order->created_at?->toIso8601String(),
                        'paid_at' => $order->paid_at?->toIso8601String(),
                        'url' => route('admin.orders'),
                        'notification_type' => $notificationType,
                        'is_read' => false,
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

        $this->publishToUsers([$userId], [
            'web' => [
                'notification' => [
                    'title' => 'Pusher Beams test',
                    'body' => 'Browser push notifications are working.',
                    'icon' => asset('images/newlogo.jpeg'),
                    'deep_link' => route('admin.notifications.test'),
                ],
            ],
        ]);
    }

    private function publishToUsers(array $userIds, array $payload): void
    {
        $this->checkUserIds($userIds);

        $instanceId = trim((string) config('services.pusher_beams.instance_id'));
        $secretKey = trim((string) config('services.pusher_beams.secret_key'));

        Http::acceptJson()
            ->withHeaders([
                'Authorization' => 'Bearer '.$secretKey,
                'X-Pusher-Library' => 'pusher-push-notifications-php 2.0.0',
            ])
            ->post(
                "https://{$instanceId}.pushnotifications.pusher.com/publish_api/v1/instances/{$instanceId}/publishes/users",
                [...$payload, 'users' => $userIds],
            )
            ->throw();
    }

    private function checkUserIds(array $userIds): void
    {
        if ($userIds === []) {
            throw new \RuntimeException('Publishes must target at least one user.');
        }
        if (count($userIds) > 1000) {
            throw new \RuntimeException('Number of user ids exceeds maximum of 1000.');
        }

        foreach ($userIds as $userId) {
            $this->checkUserId($userId);
        }
    }

    private function checkUserId(string $userId): void
    {
        if ($userId === '') {
            throw new \RuntimeException('User id cannot be empty.');
        }
        if (mb_strlen($userId) > 164) {
            throw new \RuntimeException('User id is longer than 164 characters.');
        }
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
