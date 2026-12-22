<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderConfirmed implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Order $order) {}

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
            'order_number' => $this->order->order_number,
            'customer_name' => $this->order->customer_name,
            'total' => (string) $this->order->total,
            'paid_at' => $this->order->paid_at?->toIso8601String(),
            'created_at' => $this->order->created_at?->toIso8601String(),
            'url' => route('admin.orders'),
            'notification_type' => 'payment_confirmed',
            'is_read' => false,
        ];
    }
}
