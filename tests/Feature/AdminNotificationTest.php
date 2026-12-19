<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_can_load_recent_paid_orders_as_notifications_without_pusher(): void
    {
        config(['broadcasting.default' => 'null']);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->createOrder('CC27-NOTIFY-OLD', now()->subHours(2));
        $this->createOrder('CC27-NOTIFY-NEW', now());
        $this->createOrder('CC27-NOTIFY-PENDING', null);

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.index'))
            ->assertOk()
            ->assertJsonCount(2, 'notifications')
            ->assertJsonPath('notifications.0.order_number', 'CC27-NOTIFY-NEW')
            ->assertJsonPath('notifications.1.order_number', 'CC27-NOTIFY-OLD');
    }

    public function test_non_admin_users_cannot_load_order_notifications(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson(route('admin.notifications.index'))
            ->assertForbidden();
    }

    private function createOrder(string $orderNumber, mixed $paidAt): Order
    {
        return Order::create([
            'order_number' => $orderNumber,
            'customer_name' => 'Mei Lin',
            'email' => 'mei@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'home',
            'delivery_address' => '12 Jalan Cempaka, Kuala Lumpur',
            'items' => [['name' => 'Pineapple Tarts', 'price' => 35, 'quantity' => 1]],
            'subtotal' => 35,
            'discount' => 0,
            'total' => 35,
            'status' => $paidAt ? 'paid' : 'pending',
            'paid_at' => $paidAt,
        ]);
    }
}
