<?php

namespace Tests\Feature;

use App\Events\NotificationTest;
use App\Models\Order;
use App\Models\User;
use App\Services\PusherBeams;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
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

    public function test_admin_can_open_notification_test_page(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->actingAs($admin)
            ->get(route('admin.notifications.test'))
            ->assertOk()
            ->assertSee('Pusher Channels')
            ->assertSee('Pusher Beams')
            ->assertSee('Send channel test')
            ->assertSee('Send Beams test');
    }

    public function test_channel_test_requires_configured_credentials(): void
    {
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.app_id' => null,
        ]);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->actingAs($admin)
            ->postJson(route('admin.notifications.test.channel'))
            ->assertStatus(503)
            ->assertJson(['success' => false]);
    }

    public function test_channel_test_broadcasts_a_test_event(): void
    {
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.app_id' => 'test-app',
            'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret',
            'broadcasting.connections.pusher.options.cluster' => 'ap1',
        ]);
        Event::fake([NotificationTest::class]);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->actingAs($admin)
            ->postJson(route('admin.notifications.test.channel'))
            ->assertOk()
            ->assertJson(['success' => true]);

        Event::assertDispatched(NotificationTest::class);
    }

    public function test_beams_test_sends_to_the_authenticated_admin(): void
    {
        config([
            'services.pusher_beams.instance_id' => 'test-instance',
            'services.pusher_beams.secret_key' => 'beams-test-secret-key-at-least-32-chars',
        ]);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $beams = \Mockery::mock(PusherBeams::class);
        $beams->shouldReceive('isConfigured')->once()->andReturnTrue();
        $beams->shouldReceive('sendTestNotificationToUser')->once()->with((string) $admin->id);
        $this->app->instance(PusherBeams::class, $beams);

        $this->actingAs($admin)
            ->postJson(route('admin.notifications.test.beams'))
            ->assertOk()
            ->assertJson(['success' => true]);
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
