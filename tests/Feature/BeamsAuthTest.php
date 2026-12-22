<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PusherBeams;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BeamsAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_beams_is_not_configured_when_the_secret_is_too_short(): void
    {
        config([
            'services.pusher_beams.instance_id' => 'test-instance',
            'services.pusher_beams.secret_key' => 'too-short',
        ]);

        $this->assertFalse(app(PusherBeams::class)->isConfigured());
    }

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

    public function test_beams_test_notification_uses_the_pusher_publish_api(): void
    {
        config([
            'services.pusher_beams.instance_id' => 'test-instance',
            'services.pusher_beams.secret_key' => 'beams-test-secret-key-at-least-32-chars',
        ]);
        Http::fake([
            '*' => Http::response(['publish_id' => 'test-publish'], 200),
        ]);

        app(PusherBeams::class)->sendTestNotificationToUser('123');

        Http::assertSent(fn ($request): bool => $request->url()
            === 'https://test-instance.pushnotifications.pusher.com/publish_api/v1/instances/test-instance/publishes/users'
            && $request->hasHeader('Authorization', 'Bearer beams-test-secret-key-at-least-32-chars')
            && $request->hasHeader('X-Pusher-Library', 'pusher-push-notifications-php 2.0.0')
            && $request->data()['users'] === ['123']);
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

    public function test_beams_auth_reports_sdk_errors_as_bad_gateway(): void
    {
        config([
            'services.pusher_beams.instance_id' => 'test-instance',
            'services.pusher_beams.secret_key' => 'invalid-beams-secret',
        ]);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $beams = \Mockery::mock(PusherBeams::class);
        $beams->shouldReceive('isConfigured')->once()->andReturnTrue();
        $beams->shouldReceive('generateToken')->once()->andThrow(new \RuntimeException('Invalid Beams credentials'));
        $this->app->instance(PusherBeams::class, $beams);

        $this->actingAs($admin)
            ->getJson(route('admin.beams.auth', ['user_id' => (string) $admin->id]))
            ->assertStatus(502)
            ->assertJsonStructure(['message']);
    }
}
