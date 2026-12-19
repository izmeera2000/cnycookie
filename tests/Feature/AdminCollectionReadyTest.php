<?php

namespace Tests\Feature;

use App\Mail\CollectionReady;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminCollectionReadyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_mark_a_paid_collection_order_ready_and_email_the_customer_once(): void
    {
        Mail::fake();
        $admin = $this->createAdmin();
        $order = $this->createOrder();

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'ready_for_pickup'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Order is ready for pickup, and an email was sent to the customer.');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'ready_for_pickup']);
        Mail::assertSent(CollectionReady::class, fn (CollectionReady $mail) => $mail->order->is($order)
            && $mail->hasTo($order->email)
            && str_contains($mail->render(), 'Your self-collection order is ready.')
            && str_contains($mail->render(), $order->order_number));
        $this->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('value="ready_for_pickup"', false)
            ->assertSee('Ready for pickup');

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'ready_for_pickup'])
            ->assertRedirect();

        Mail::assertSentCount(1);
    }

    public function test_home_delivery_orders_cannot_be_marked_ready_for_pickup(): void
    {
        Mail::fake();
        $admin = $this->createAdmin();
        $order = $this->createOrder([
            'order_number' => 'CC27-HOME1234',
            'delivery_method' => 'home',
            'delivery_address' => '12 Jalan Cempaka, Kuala Lumpur',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'ready_for_pickup'])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'preparing']);
        Mail::assertNothingSent();
    }

    private function createOrder(array $attributes = []): Order
    {
        return Order::create(array_merge([
            'order_number' => 'CC27-COLLECT123',
            'customer_name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'collection',
            'delivery_address' => null,
            'items' => [['name' => 'Pineapple Tarts', 'price' => 35, 'quantity' => 1]],
            'subtotal' => 35,
            'discount' => 0,
            'total' => 35,
            'status' => 'preparing',
            'paid_at' => now(),
        ], $attributes));
    }

    private function createAdmin(): User
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }
}
