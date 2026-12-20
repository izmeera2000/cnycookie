<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BeamsAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_can_get_a_beams_token_for_their_own_account(): void
    {
        config([
            'services.pusher_beams.instance_id' => 'test-instance',
            'services.pusher_beams.secret_key' => 'beams-test-secret-key-at-least-32-chars',
        ]);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->actingAs($admin)
            ->getJson(route('admin.beams.auth', ['user_id' => (string) $admin->id]))
            ->assertOk()
            ->assertJsonStructure(['token']);
    }

    public function test_admins_can_opt_in_to_browser_notifications_when_beams_is_configured(): void
    {
        config([
            'services.pusher_beams.instance_id' => 'test-instance',
            'services.pusher_beams.secret_key' => 'beams-test-secret-key-at-least-32-chars',
        ]);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('id="admin-push-toggle"', false)
            ->assertSee('Enable browser notifications');
    }

    public function test_admins_cannot_get_a_beams_token_for_another_account(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $otherUser = User::factory()->create();

        $this->actingAs($admin)
            ->getJson(route('admin.beams.auth', ['user_id' => (string) $otherUser->id]))
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_get_a_beams_token(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson(route('admin.beams.auth', ['user_id' => (string) $user->id]))
            ->assertForbidden();
    }
}
