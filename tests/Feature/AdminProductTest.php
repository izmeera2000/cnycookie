<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_product_page_uses_add_and_edit_modals(): void
    {
        $this->product();

        $response = $this->actingAs($this->admin())->get('/admin/products');
        $response->assertOk()
            ->assertSee('id="addProductModal"', false)
            ->assertSee('id="editProductModal"', false)
            ->assertSee('position-fixed bottom-0 end-0 p-3', false)
            ->assertSee('data-edit-product', false)
            ->assertSee('name="commission_type"', false)
            ->assertSee('Fixed amount (RM)', false)
            ->assertSee('data-commission-label', false)
            ->assertDontSee('alert alert-danger', false)
            ->assertSee('class="table admin-table align-middle cookie-menu-table"', false)
            ->assertSee('data-label="Category"', false)
            ->assertSee('class="visibility-toggle visibility-toggle-on"', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('admin-products.js?v=', false)
            ->assertDontSee('<details class="product-edit">', false);

        $this->assertStringContainsString(
            "document.querySelectorAll('select[data-commission-type]')",
            file_get_contents(public_path('js/admin-products.js')),
        );
        $this->assertStringContainsString(
            "Commission value (RM)",
            file_get_contents(public_path('js/admin-products.js')),
        );
    }

    public function test_admin_can_create_a_product_with_ajax(): void
    {
        $this->actingAs($this->admin())
            ->postJson(route('admin.products.store'), $this->productData())
            ->assertOk()
            ->assertJsonPath('message', 'Cookie added to the menu.')
            ->assertJsonStructure(['product_id', 'product_html']);

        $this->assertDatabaseHas('products', ['name' => 'New Year Almond Bites', 'commission_rate' => '7.50']);
    }

    public function test_admin_can_update_a_product_with_ajax(): void
    {
        $product = $this->product();
        $data = $this->productData();
        $data['name'] = 'Updated Almond Bites';

        $this->actingAs($this->admin())
            ->patchJson(route('admin.products.update', $product), $data)
            ->assertOk()
            ->assertJsonPath('message', 'Cookie details updated.')
            ->assertJsonPath('product_id', $product->id)
            ->assertJsonStructure(['product_html']);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Almond Bites',
            'commission_rate' => '7.50',
        ]);
    }

    public function test_admin_can_upload_a_product_picture(): void
    {
        $image = UploadedFile::fake()->image('chocolate-chip.jpg');

        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), [
                ...$this->productData(),
                'image_url' => null,
                'image' => $image,
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $imageUrl = Product::query()->where('name', 'New Year Almond Bites')->value('image_url');
        $this->assertStringStartsWith('/images/products/cookie-', $imageUrl);
        $this->assertFileExists(public_path(ltrim($imageUrl, '/')));

        unlink(public_path(ltrim($imageUrl, '/')));
    }

    public function test_ajax_product_validation_returns_field_errors(): void
    {
        $this->actingAs($this->admin())
            ->postJson(route('admin.products.store'), ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'category', 'price', 'commission_rate', 'stock', 'image_url', 'description']);
    }

    public function test_admin_cannot_set_product_commission_above_one_hundred_percent(): void
    {
        $this->actingAs($this->admin())
            ->postJson(route('admin.products.store'), [...$this->productData(), 'commission_rate' => 100.01])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('commission_rate');
    }

    public function test_admin_can_create_a_product_with_fixed_commission(): void
    {
        $this->actingAs($this->admin())
            ->postJson(route('admin.products.store'), [
                ...$this->productData(),
                'commission_type' => 'fixed',
                'commission_rate' => 2,
            ])
            ->assertOk();

        $this->assertDatabaseHas('products', [
            'name' => 'New Year Almond Bites',
            'commission_type' => 'fixed',
            'commission_rate' => '2.00',
        ]);
    }

    public function test_admin_can_toggle_product_visibility(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin())
            ->patch(route('admin.products.toggle-visibility', $product))
            ->assertRedirect(route('admin.products'))
            ->assertSessionHas('success', 'Cookie hidden from the storefront.');

        $this->assertFalse($product->fresh()->is_active);

        $this->actingAs($this->admin())
            ->patch(route('admin.products.toggle-visibility', $product))
            ->assertRedirect(route('admin.products'))
            ->assertSessionHas('success', 'Cookie visible in the storefront.');

        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_admin_can_toggle_product_visibility_with_ajax(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin())
            ->patchJson(route('admin.products.toggle-visibility', $product))
            ->assertOk()
            ->assertJson([
                'message' => 'Cookie hidden from the storefront.',
                'product_id' => $product->id,
                'active_products_count' => 0,
            ])
            ->assertJsonStructure(['product_html']);

        $this->assertFalse($product->fresh()->is_active);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return $user;
    }

    private function product(): Product
    {
        return Product::create([
            'name' => 'Old Almond Bites',
            'slug' => 'old-almond-bites',
            'category' => 'Traditional',
            'description' => 'Crisp almond cookies.',
            'price' => 28,
            'commission_rate' => 5,
            'commission_type' => 'percentage',
            'image_url' => 'https://example.test/almonds.jpg',
            'stock' => 12,
            'is_featured' => false,
            'is_active' => true,
        ]);
    }

    private function productData(): array
    {
        return [
            'name' => 'New Year Almond Bites',
            'category' => 'Traditional',
            'description' => 'Crunchy almond cookies for the festive table.',
            'price' => 32,
            'commission_rate' => 7.5,
            'commission_type' => 'percentage',
            'image_url' => 'https://example.test/new-year-almonds.jpg',
            'stock' => 18,
            'is_featured' => true,
            'is_active' => true,
        ];
    }
}
