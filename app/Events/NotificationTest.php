<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationTest implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function broadcastOn(): array
    {
        return [new PrivateChannel('admin-orders')];
    }

    public function broadcastAs(): string
    {
        return 'order.confirmed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'order_number' => 'PUSHER-TEST',
            'customer_name' => 'Pusher test',
            'total' => '0.00',
            'paid_at' => now()->toIso8601String(),
            'url' => route('admin.notifications.test'),
        ];
    }
}
