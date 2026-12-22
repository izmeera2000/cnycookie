<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminWaybillTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_preview_and_download_the_sample_waybill(): void
    {
        $this->actingAs($this->createAdmin());

        $this->get(route('admin.waybills.preview'))
            ->assertOk()
            ->assertSee('Waybill template')
            ->assertSee('Taylor Tan')
            ->assertSee('Pineapple Tarts')
            ->assertSee(route('admin.waybills.preview.pdf'));

        $this->get(route('admin.waybills.preview.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_download_a_waybill_for_a_paid_home_delivery_order(): void
    {
        $this->actingAs($this->createAdmin());
        $order = $this->createOrder([
            'status' => 'paid',
            'paid_at' => now(),
            'delivery_address' => '42 Jalan Merdeka, Kuala Lumpur',
        ]);

        $this->get(route('admin.orders.waybill', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename='.$order->order_number.'-waybill.pdf');
    }

    public function test_orders_page_links_to_waybills_only_for_paid_home_deliveries(): void
    {
        $this->actingAs($this->createAdmin());
        $homeOrder = $this->createOrder([
            'status' => 'paid',
            'paid_at' => now(),
            'delivery_latitude' => '3.1390000',
            'delivery_longitude' => '101.6869000',
        ]);
        $collectionOrder = $this->createOrder([
            'order_number' => 'CC27-COLLECT',
            'status' => 'paid',
            'paid_at' => now(),
            'delivery_method' => 'collection',
        ]);

        $this->get(route('admin.orders'))
            ->assertOk()
            ->assertSee(route('admin.orders.waybill', $homeOrder), false)
            ->assertSee(route('admin.orders.receipt', $homeOrder), false)
            ->assertSee('aria-label="See more details for '.$homeOrder->order_number.'"', false)
            ->assertSee('Open delivery pin')
            ->assertDontSee(route('admin.orders.waybill', $collectionOrder), false)
            ->assertSee('Waybill');
    }

    public function test_waybill_is_unavailable_for_unpaid_or_collection_orders(): void
    {
        $this->actingAs($this->createAdmin());
        $unpaidOrder = $this->createOrder();
        $collectionOrder = $this->createOrder([
            'order_number' => 'CC27-COLLECT',
            'status' => 'paid',
            'paid_at' => now(),
            'delivery_method' => 'collection',
        ]);

        $this->get(route('admin.orders.waybill', $unpaidOrder))->assertNotFound();
        $this->get(route('admin.orders.waybill', $collectionOrder))->assertNotFound();
    }

    private function createAdmin(): User
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function createOrder(array $attributes = []): Order
    {
        return Order::create(array_merge([
            'order_number' => 'CC27-WAYBILL',
            'customer_name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'home',
            'delivery_address' => '12 Jalan Cempaka, Kuala Lumpur',
            'items' => [
                ['name' => 'Pineapple Tarts', 'price' => 35, 'quantity' => 2],
            ],
            'subtotal' => 70,
            'discount' => 0,
            'total' => 70,
            'status' => 'pending',
        ], $attributes));
    }
}
