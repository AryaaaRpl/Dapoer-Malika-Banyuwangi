<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class AdminProductCrudTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsLocalDevAdmin(): User
    {
        $this->app->detectEnvironment(fn () => 'local');
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');

        $user = User::factory()->create(['email' => 'dev-admin@example.test']);
        $this->actingAs($user);
        $this->withSession(['_token' => 'test-csrf-token']);
        $this->withHeader('X-CSRF-TOKEN', 'test-csrf-token');

        return $user;
    }

    public function test_guest_unauthorized_user_and_non_local_env_cannot_access_products(): void
    {
        $this->withoutVite();

        $this->get(route('admin.products.index'))->assertRedirect(route('admin.login'));

        $this->app->detectEnvironment(fn () => 'local');
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');
        $otherUser = User::factory()->create(['email' => 'other@example.test']);
        $this->actingAs($otherUser)->get(route('admin.products.index'))->assertForbidden();

        $this->app->detectEnvironment(fn () => 'production');
        $devUser = User::factory()->create(['email' => 'dev-admin@example.test']);
        $this->actingAs($devUser)->get(route('admin.products.index'))->assertForbidden();
    }

    public function test_product_crud_validation_and_generated_column_protection(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $category = Category::factory()->create();

        // Invalid category & negative price
        $this->post(route('admin.products.store'), [
            'category_id' => 999999,
            'name' => 'Produk Salah',
            'description' => 'Deskripsi',
            'price' => -500,
        ])->assertSessionHasErrors(['category_id', 'price']);

        // Valid creation ignores tampered active_slug / is_published
        $response = $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Nasi Tempong',
            'slug' => '',
            'active_slug' => 'tampered-slug',
            'is_published' => '1',
            'description' => 'Nasi tempong khas Banyuwangi.',
            'price' => 28000,
            'is_available' => '1',
            'is_featured' => '1',
        ]);

        $product = Product::query()->where('slug', 'nasi-tempong')->firstOrFail();
        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertSame('nasi-tempong', $product->active_slug);
        $this->assertFalse($product->is_published);
        $this->assertTrue($product->is_available);
        $this->assertTrue($product->is_featured);

        // Update product
        $this->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => 'Nasi Tempong Spesial',
            'slug' => 'nasi-tempong-spesial',
            'description' => 'Diperbarui.',
            'price' => 32000,
            'is_available' => '1',
        ])->assertRedirect(route('admin.products.edit', $product->fresh()));

        $this->assertSame(32000, $product->fresh()->price);
        $this->assertFalse($product->fresh()->is_featured);
    }

    public function test_published_product_requires_at_least_one_image_and_lifecycle_transitions_return_to_draft(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $product = Product::factory()->create(['is_published' => false]);

        // Cannot publish without image
        $this->patch(route('admin.products.publish', $product))
            ->assertSessionHasErrors('lifecycle');
        $this->assertFalse($product->fresh()->is_published);

        // Attach an image, now publish succeeds
        ProductImage::factory()->primary()->for($product, 'product')->create();

        $this->patch(route('admin.products.publish', $product))
            ->assertSessionHasNoErrors();
        $this->assertTrue($product->fresh()->is_published);

        // Unpublish -> Draft
        $this->patch(route('admin.products.unpublish', $product))
            ->assertSessionHasNoErrors();
        $this->assertFalse($product->fresh()->is_published);

        // Re-publish, then Archive -> Unarchive returns to Draft (never auto-published)
        $this->patch(route('admin.products.publish', $product))->assertSessionHasNoErrors();
        $this->patch(route('admin.products.archive', $product))->assertSessionHasNoErrors();
        $this->assertNotNull($product->fresh()->archived_at);

        $this->patch(route('admin.products.unarchive', $product))->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->archived_at);
        $this->assertFalse($product->fresh()->is_published);

        // Re-publish, then Soft Delete -> Restore returns to Draft (never auto-published)
        $this->patch(route('admin.products.publish', $product))->assertSessionHasNoErrors();
        $this->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $trashed = Product::withTrashed()->findOrFail($product->id);
        $this->assertTrue($trashed->trashed());
        $this->assertNull($trashed->archived_at);
        $this->assertFalse($trashed->is_published);

        $this->post(route('admin.products.restore', $trashed))
            ->assertSessionHasNoErrors();

        $restored = $product->fresh();
        $this->assertFalse($restored->trashed());
        $this->assertFalse($restored->is_published);
        $this->assertNull($restored->archived_at);
    }

    public function test_slug_collision_on_create_and_restore_is_rejected_safely(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $category = Category::factory()->create();
        $original = Product::factory()->for($category, 'category')->create(['slug' => 'rujak-soto']);

        // Duplicate active_slug rejected on create
        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Rujak Soto Lain',
            'slug' => 'rujak-soto',
            'description' => 'Deskripsi',
            'price' => 20000,
        ])->assertSessionHasErrors('slug');

        // Soft delete frees slug
        $this->delete(route('admin.products.destroy', $original));

        // New product reuses slug
        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Rujak Soto Baru',
            'slug' => 'rujak-soto',
            'description' => 'Deskripsi',
            'price' => 22000,
        ])->assertSessionHasNoErrors();

        // Restoring original must fail safely without stealing slug
        $this->post(route('admin.products.restore', $original))
            ->assertSessionHasErrors('lifecycle');
        $this->assertTrue(Product::withTrashed()->findOrFail($original->id)->trashed());

        // After updating slug on trashed product, restore succeeds
        $this->put(route('admin.products.update', $original), [
            'category_id' => $category->id,
            'name' => $original->name,
            'slug' => 'rujak-soto-lama',
            'description' => $original->description,
            'price' => $original->price,
        ])->assertSessionHasNoErrors();

        $this->post(route('admin.products.restore', $original->fresh()))
            ->assertSessionHasNoErrors();
        $this->assertFalse(Product::query()->findOrFail($original->id)->trashed());
    }

    public function test_product_index_supports_search_category_and_lifecycle_filters(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $catA = Category::factory()->create(['name' => 'Kue']);
        $catB = Category::factory()->create(['name' => 'Minuman']);

        $published = Product::factory()->for($catA, 'category')->published()->create(['name' => 'Apem Spesial']);
        $draft = Product::factory()->for($catB, 'category')->create(['name' => 'Es Teh']);

        $this->get(route('admin.products.index', [
            'lifecycle' => 'published',
            'category' => $catA->id,
            'q' => 'Apem',
        ]))
            ->assertOk()
            ->assertSee($published->name)
            ->assertDontSee($draft->name);
    }

    public function test_published_product_with_uploaded_image_appears_on_landing_page_with_relative_storage_url(): void
    {
        $this->withoutVite();

        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->for($category, 'category')->published()->featured()->create([
            'name' => 'Nasi Kuning Spesial',
            'price' => 15000,
            'is_available' => true,
        ]);

        // Even if is_primary is false, HomeController falls back to first gallery image and uses /storage/...
        ProductImage::factory()->for($product, 'product')->create([
            'disk' => 'public',
            'path' => 'products/nasi-kuning-test.webp',
            'is_primary' => false,
            'sort_order' => 1,
        ]);

        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertSee('Nasi Kuning Spesial');
        $response->assertSee('Rp 15.000');
        $response->assertSee('/storage/products/nasi-kuning-test.webp', false);
    }

    public function test_zero_price_product_is_consistent_across_visibility_catalog_sitemap_and_cart(): void
    {
        $this->withoutVite();
        $category = Category::factory()->create(['is_active' => true]);
        $freeProduct = Product::factory()->for($category, 'category')->published()->create([
            'name' => 'Sambal Gratis',
            'slug' => 'sambal-gratis',
            'price' => 0,
            'is_available' => true,
        ]);

        $this->assertTrue($freeProduct->fresh()->isPubliclyVisible());
        $this->assertTrue(Product::query()->publiclyVisible()->whereKey($freeProduct->id)->exists());

        $this->get(route('catalog.index'))->assertOk()->assertSee('Sambal Gratis');
        $this->get(route('products.show', $freeProduct->slug))->assertOk()->assertSee('Sambal Gratis');
        $this->get(route('sitemap'))->assertOk()->assertSee($freeProduct->slug);

        $this->post(route('cart.items.store'), [
            'product_id' => $freeProduct->id,
            'quantity' => 2,
            'redirect_to' => 'cart',
        ])->assertRedirect(route('cart.index'));

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Sambal Gratis')
            ->assertDontSee('tidak memenuhi syarat pemesanan');
    }

    public function test_active_lifecycle_filter_excludes_archived_and_trashed_and_invalid_transitions_fail(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $category = Category::factory()->create();
        $draft = Product::factory()->for($category, 'category')->create(['name' => 'Draft Item', 'is_published' => false]);
        $published = Product::factory()->for($category, 'category')->published()->create(['name' => 'Published Item']);
        $unavailable = Product::factory()->for($category, 'category')->published()->create([
            'name' => 'Unavailable Item',
            'is_available' => false,
        ]);
        $archived = Product::factory()->for($category, 'category')->create(['name' => 'Archived Item', 'archived_at' => now()]);
        $trashed = Product::factory()->for($category, 'category')->create(['name' => 'Trashed Item']);
        $trashed->delete();

        // Default 'active' tab must include draft, published, unavailable, and exclude archived/trashed
        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Draft Item')
            ->assertSee('Published Item')
            ->assertSee('Unavailable Item')
            ->assertDontSee('Archived Item')
            ->assertDontSee('Trashed Item');

        // Archived tab shows only archived
        $this->get(route('admin.products.index', ['lifecycle' => 'archived']))
            ->assertOk()
            ->assertSee('Archived Item')
            ->assertDontSee('Draft Item');

        // Invalid lifecycle transitions must fail safely with 422/errors
        $this->patch(route('admin.products.publish', $archived))->assertSessionHasErrors('lifecycle');
        $this->patch(route('admin.products.unpublish', $archived))->assertSessionHasErrors('lifecycle');
        $this->patch(route('admin.products.unarchive', $draft))->assertSessionHasErrors('lifecycle');
        $this->post(route('admin.products.restore', $draft))->assertSessionHasErrors('lifecycle');
        $this->patch(route('admin.products.archive', $trashed))->assertNotFound();
    }

    public function test_product_search_escapes_like_wildcards(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $category = Category::factory()->create();
        Product::factory()->for($category, 'category')->create(['name' => 'Paket 100% Halal', 'slug' => 'paket-100-halal']);
        Product::factory()->for($category, 'category')->create(['name' => 'Kue_Lapis', 'slug' => 'kue-lapis']);
        Product::factory()->for($category, 'category')->create(['name' => 'Bakso Spesial', 'slug' => 'bakso-spesial']);

        $this->get(route('admin.products.index', ['q' => '100%']))
            ->assertOk()
            ->assertSee('Paket 100% Halal')
            ->assertDontSee('Bakso Spesial');

        $this->get(route('admin.products.index', ['q' => 'Kue_']))
            ->assertOk()
            ->assertSee('Kue_Lapis')
            ->assertDontSee('Bakso Spesial');
    }

    public function test_product_price_input_renders_rupiah_formatting_preserves_old_input_and_rejects_formatted_backend_strings(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $category = Category::factory()->create();

        // Create form renders Rp prefix and hidden numeric price input
        $this->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('data-rupiah-input', false)
            ->assertSee('name="price"', false)
            ->assertSee('>Rp<', false);

        // Validation error preserves and formats previously entered price (25000 -> 25.000)
        $this->from(route('admin.products.create'))
            ->followingRedirects()
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => '',
                'description' => 'Deskripsi',
                'price' => '25000',
            ])
            ->assertOk()
            ->assertSee('value="25.000"', false)
            ->assertSee('value="25000"', false);

        // Backend strictly rejects formatted string 'Rp 25.000' in raw price field
        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Produk String',
            'description' => 'Deskripsi',
            'price' => 'Rp 25.000',
        ])->assertSessionHasErrors('price');

        // Numeric 25000 persists as integer and edit form displays 25.000
        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Nasi Goreng QA',
            'description' => 'Deskripsi',
            'price' => '25000',
        ])->assertSessionHasNoErrors();

        $product = Product::query()->where('name', 'Nasi Goreng QA')->firstOrFail();
        $this->assertSame(25000, $product->price);

        $this->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('value="25.000"', false)
            ->assertSee('value="25000"', false);

        // Zero price remains valid and formats as '0'
        $this->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => 'Nasi Goreng QA',
            'slug' => $product->slug,
            'description' => 'Deskripsi',
            'price' => '0',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, $product->fresh()->price);
        $this->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('value="0"', false);
    }
}
