<?php

namespace Tests\Feature;

use App\Events\NotificationTest;
use App\Models\Order;
use App\Models\User;
use App\Services\PusherBeams;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_can_load_recent_orders_as_notifications_without_pusher(): void
    {
        config(['broadcasting.default' => 'null']);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->createOrder('CC27-NOTIFY-OLD', now()->subHours(2), now()->subHours(2));
        $this->createOrder('CC27-NOTIFY-NEW', now(), now()->subHour());
        $this->createOrder('CC27-NOTIFY-PENDING', null, now());

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.index'))
            ->assertOk()
            ->assertJsonCount(3, 'notifications')
            ->assertJsonPath('notifications.0.order_number', 'CC27-NOTIFY-PENDING')
            ->assertJsonPath('notifications.0.notification_type', 'order_received')
            ->assertJsonPath('notifications.0.is_read', false)
            ->assertJsonPath('notifications.1.order_number', 'CC27-NOTIFY-NEW')
            ->assertJsonPath('notifications.2.order_number', 'CC27-NOTIFY-OLD');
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
            ->assertSee('Send Beams test')
            ->assertSee('admin-notification-menu-header', false)
            ->assertSee('id="admin-mark-notifications-read"', false);
    }

    public function test_admin_session_success_uses_a_toast_not_an_alert(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->actingAs($admin)
            ->withSession(['success' => 'Order status updated.'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('window.adminSessionMessages', false)
            ->assertSee('Order status updated.', false)
            ->assertDontSee('alert alert-success', false);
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

    public function test_beams_order_notification_includes_dropdown_data(): void
    {
        config([
            'services.pusher_beams.instance_id' => 'test-instance',
            'services.pusher_beams.secret_key' => 'beams-test-secret-key-at-least-32-chars',
        ]);
        Http::fake([
            '*' => Http::response(['publish_id' => 'test-publish'], 200),
        ]);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $order = $this->createOrder('CC27-BEAMS-NEW', null, now(), $admin->id);

        app(PusherBeams::class)->notifyAdminsAboutOrderReceived($order);

        Http::assertSent(fn ($request): bool => $request->data()['web']['data']['order_number'] === 'CC27-BEAMS-NEW'
            && $request->data()['web']['data']['notification_type'] === 'order_received');
    }

    public function test_beams_payment_notification_includes_dropdown_data(): void
    {
        config([
            'services.pusher_beams.instance_id' => 'test-instance',
            'services.pusher_beams.secret_key' => 'beams-test-secret-key-at-least-32-chars',
        ]);
        Http::fake([
            '*' => Http::response(['publish_id' => 'test-publish'], 200),
        ]);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $order = $this->createOrder('CC27-BEAMS-PAID', now(), now(), $admin->id);

        app(PusherBeams::class)->notifyAdminsAboutPaymentConfirmed($order);

        Http::assertSent(fn ($request): bool => $request->data()['web']['data']['order_number'] === 'CC27-BEAMS-PAID'
            && $request->data()['web']['data']['notification_type'] === 'payment_confirmed'
            && $request->data()['web']['data']['paid_at'] !== null);
    }

    public function test_admin_can_mark_notifications_read(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $order = $this->createOrder('CC27-READ-NEW', null, now());

        $this->actingAs($admin)
            ->patchJson(route('admin.notifications.read', $order))
            ->assertOk()
            ->assertJson(['success' => true, 'is_read' => true]);

        $this->assertNotNull($order->fresh()->notification_read_at);

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.index'))
            ->assertJsonPath('notifications.0.is_read', true);
    }

    public function test_admin_can_mark_all_notifications_read(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->createOrder('CC27-READ-OLD', null, now()->subHour());
        $this->createOrder('CC27-READ-NEW', null, now());

        $this->actingAs($admin)
            ->patchJson(route('admin.notifications.read-all'))
            ->assertOk()
            ->assertJson(['success' => true, 'is_read' => true]);

        $this->assertDatabaseCount('orders', 2);
        $this->assertSame(2, Order::query()->whereNotNull('notification_read_at')->count());
    }

    private function createOrder(string $orderNumber, mixed $paidAt, mixed $createdAt, ?int $sellerId = null): Order
    {
        $order = Order::create([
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
            'seller_id' => $sellerId,
        ]);

        $order->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        return $order;
    }
}
