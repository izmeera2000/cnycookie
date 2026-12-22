<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminQrCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        foreach (glob(public_path('images/face-to-face-qr-*')) ?: [] as $file) {
            File::delete($file);
        }
        File::delete(storage_path('app/face-to-face-qr.json'));
        parent::tearDown();
    }

    public function test_admin_can_open_qr_settings_page(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.qr-code'))
            ->assertOk()
            ->assertSee('DuitNow QR code')
            ->assertSee('QR picture');
    }

    public function test_admin_can_upload_qr_image(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $upload = UploadedFile::fake()->createWithContent(
            'duitnow.png',
            $png
        );

        $this->actingAs($this->admin())
            ->post(route('admin.qr-code.update'), ['qr_image' => $upload])
            ->assertRedirect(route('admin.qr-code'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(is_file(storage_path('app/face-to-face-qr.json')));
        $override = json_decode((string) File::get(storage_path('app/face-to-face-qr.json')), true);
        $this->assertStringStartsWith('images/face-to-face-qr-', $override['image']);
        $this->assertTrue(is_file(public_path($override['image'])));
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return $user;
    }
}
