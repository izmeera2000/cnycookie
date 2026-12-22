<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_has_simple_copy_and_password_visibility_toggle(): void
    {
        $this->get('/admin/login')->assertOk()
            ->assertSee('<title>Login', false)
            ->assertSee('>Email</label>', false)
            ->assertSee('Show password')
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('>Login</button>', false)
            ->assertSee('images/newlogo.jpeg')
            ->assertSee('class="admin-login-watermark"', false)
            ->assertSee('noindex,nofollow')
            ->assertDontSee('aria-label="Breadcrumb"', false)
            ->assertDontSee('Store administration')
            ->assertDontSee('Admin email');
    }

    public function test_admin_user_can_log_in(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.test', 'password' => 'secret']);
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'secret'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_just_logged_in', true);

        $this->assertAuthenticatedAs($user);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('"promptForNotifications":true', false);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('"promptForNotifications":true', false);
    }

    public function test_non_admin_user_cannot_log_in(): void
    {
        User::factory()->create(['email' => 'customer@example.test', 'password' => 'secret']);

        $this->post('/admin/login', ['email' => 'customer@example.test', 'password' => 'secret'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_role_can_access_the_dashboard(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        $this->actingAs($user)->get('/admin')->assertOk()
            ->assertSee('Sales at a glance')
            ->assertSee('data-bs-toggle="dropdown"', false)
            ->assertSee('class="nav-submenu', false)
            ->assertSee('Pending payment')
            ->assertSee('Ready for pickup')
            ->assertSee('Add an order')
            ->assertSee('Log out')
            ->assertSee(route('admin.logout'))
            ->assertSee('id="admin-notification-button"', false)
            ->assertSee('Notifications')
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('admin-breadcrumb-current', false)
            ->assertSee('dashboard-grid-4 admin-stats', false)
            ->assertDontSee('Cookies on the menu')
            ->assertDontSee('Configure Pusher')
            ->assertDontSee('data-bs-target="#addProductModal"', false)
            ->assertDontSee('id="addProductModal"', false)
            ->assertDontSee('admin-products.js?v=', false);
    }

    public function test_non_admin_users_cannot_access_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_non_admin_users_cannot_authorize_order_broadcasts(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '123.456',
                'channel_name' => 'private-admin-orders',
            ])
            ->assertForbidden();
    }

    public function test_admins_can_authorize_private_order_broadcasts(): void
    {
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.app_id' => 'test-app',
            'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret',
            'broadcasting.connections.pusher.options.cluster' => 'ap1',
        ]);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->assertTrue($admin->hasRole('admin'));
        $channels = Broadcast::connection()->getChannels();
        $this->assertTrue($channels->has('admin-orders'));
        $this->assertTrue($channels->get('admin-orders')($admin));

        $response = $this->actingAs($admin)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '123.456',
                'channel_name' => 'private-admin-orders',
            ]);

        $this->assertSame(200, $response->status(), $response->getContent());
        $response->assertJsonStructure(['auth']);
    }
}
