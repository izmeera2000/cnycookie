<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_creates_three_accounts_with_admin_role(): void
    {
        $this->seed(AdminSeeder::class);

        $expectedNames = [
            'admin@luckycookie.test' => 'JC',
            'admin2@luckycookie.test' => 'KW',
            'admin3@luckycookie.test' => 'JH',
        ];

        foreach ($expectedNames as $email => $name) {
            $user = User::query()->where('email', $email)->first();

            $this->assertNotNull($user);
            $this->assertSame($name, $user->name);
            $this->assertTrue($user->hasRole('admin'));
        }

        $this->assertSame(3, User::query()->count());

        $this->seed(AdminSeeder::class);
        $this->assertSame(3, User::query()->count());
    }
}
