<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminEmailTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_preview_the_paid_order_email_template(): void
    {
        $this->actingAs($this->createAdmin());

        $this->get(route('admin.email-templates.preview'))
            ->assertOk()
            ->assertSee('Order email template')
            ->assertSee(route('admin.email-templates.content'), false);

        $this->get(route('admin.email-templates.content'))
            ->assertOk()
            ->assertSee('Payment confirmed')
            ->assertSee('CC27-EXAMPLE')
            ->assertSee('Pineapple Tarts')
            ->assertSee('Delivery charge')
            ->assertSee('RM 8.00')
            ->assertSee('RM 103.00')
            ->assertSee('images/tsiahjiuzhi-logo.svg');

        $this->get(route('admin.receipts.preview'))
            ->assertOk()
            ->assertSee('Delivery charge')
            ->assertSee('RM 8.00')
            ->assertSee('RM 68.00');
    }

    public function test_non_admin_users_cannot_preview_the_email_template(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.email-templates.preview'))
            ->assertForbidden();
    }

    private function createAdmin(): User
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }
}
