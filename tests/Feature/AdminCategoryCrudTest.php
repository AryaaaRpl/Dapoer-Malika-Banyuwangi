<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\Catalog\CategoryService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PDOException;
use Tests\TestCase;

class AdminCategoryCrudTest extends TestCase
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

    public function test_csrf_protection_rejects_post_without_token_in_local_mode(): void
    {
        $this->withoutVite();
        $this->app->detectEnvironment(fn () => 'local');
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');
        $user = User::factory()->create(['email' => 'dev-admin@example.test']);

        $this->actingAs($user)
            ->post(route('admin.categories.store'), ['name' => 'No CSRF'])
            ->assertStatus(419);
    }

    public function test_guest_unauthorized_user_and_non_local_env_cannot_access_categories(): void
    {
        $this->withoutVite();

        $this->get(route('admin.categories.index'))->assertRedirect(route('admin.login'));

        $this->app->detectEnvironment(fn () => 'local');
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');
        $otherUser = User::factory()->create(['email' => 'other@example.test']);
        $this->actingAs($otherUser)->get(route('admin.categories.index'))->assertForbidden();

        $this->app->detectEnvironment(fn () => 'production');
        $devUser = User::factory()->create(['email' => 'dev-admin@example.test']);
        $this->actingAs($devUser)->get(route('admin.categories.index'))->assertForbidden();
    }

    public function test_admin_can_create_read_update_and_toggle_category_without_mutating_products(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $createRes = $this->post(route('admin.categories.store'), [
            'name' => 'Kue Basah',
            'slug' => '',
            'description' => 'Aneka kue basah tradisional',
            'sort_order' => 1,
            'is_active' => '1',
        ]);

        $createRes->assertRedirect(route('admin.categories.index'));
        $category = Category::query()->where('slug', 'kue-basah')->firstOrFail();

        $product = Product::factory()->for($category, 'category')->published()->create();

        $this->get(route('admin.categories.index', ['q' => 'Basah']))
            ->assertOk()
            ->assertSee('Kue Basah');

        $this->put(route('admin.categories.update', $category), [
            'name' => 'Kue Basah Spesial',
            'slug' => 'kue-basah-spesial',
            'description' => 'Diperbarui',
            'sort_order' => 2,
            'is_active' => '1',
        ])->assertRedirect(route('admin.categories.edit', $category->fresh()));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Kue Basah Spesial',
            'slug' => 'kue-basah-spesial',
            'sort_order' => 2,
        ]);

        // Deactivate category -> must NOT mutate product lifecycle
        $this->patch(route('admin.categories.toggle-active', $category))->assertRedirect();
        $this->assertFalse($category->fresh()->is_active);
        $this->assertTrue($product->fresh()->is_published);
        $this->assertNull($product->fresh()->archived_at);
        $this->assertNull($product->fresh()->deleted_at);

        // Reactivate category
        $this->patch(route('admin.categories.toggle-active', $category))->assertRedirect();
        $this->assertTrue($category->fresh()->is_active);
    }

    public function test_category_slug_must_be_unique_and_referenced_category_cannot_be_deleted(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $category = Category::factory()->create(['slug' => 'nasi-kotak']);

        $this->post(route('admin.categories.store'), [
            'name' => 'Nasi Kotak Duplikat',
            'slug' => 'nasi-kotak',
            'sort_order' => 0,
            'is_active' => '1',
        ])->assertSessionHasErrors('slug');

        $product = Product::factory()->for($category, 'category')->create();

        $this->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('category');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Even soft-deleted product still references category via FK
        $product->delete();
        $this->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('category');

        // Once unreferenced, deletion succeeds
        $otherCategory = Category::factory()->create();
        $product->update(['category_id' => $otherCategory->id]);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_delete_handles_fk_race_gracefully_without_leaking_sql(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $category = Category::factory()->create();

        $fkPdo = new PDOException('SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed', 23000);
        $fkPdo->errorInfo = ['23000', 19, 'FOREIGN KEY constraint failed'];
        $fkQueryException = new QueryException('sqlite', 'delete from "categories"', [], $fkPdo);

        $mock = $this->mock(CategoryService::class);
        $mock->shouldReceive('delete')->once()->andThrow($fkQueryException);

        $response = $this->delete(route('admin.categories.destroy', $category));
        $response->assertSessionHasErrors('category');
        $errorMessage = (string) session('errors')->first('category');
        $this->assertStringNotContainsString('SQLSTATE', $errorMessage);
        $this->assertStringNotContainsString('delete from', $errorMessage);
    }

    public function test_category_delete_does_not_swallow_unrelated_db_errors(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $category = Category::factory()->create();

        $connPdo = new PDOException('SQLSTATE[08006]: Connection failure', 8006);
        $connPdo->errorInfo = ['08006', 0, 'Connection failure'];
        $connQueryException = new QueryException('sqlite', 'delete from "categories"', [], $connPdo);

        $mock = $this->mock(CategoryService::class);
        $mock->shouldReceive('delete')->once()->andThrow($connQueryException);

        $this->withoutExceptionHandling();
        $this->expectException(QueryException::class);
        $this->delete(route('admin.categories.destroy', $category));
    }

    public function test_category_create_and_update_persist_checked_unchecked_and_omitted_is_active(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        // Unchecked HTML form (hidden input sends '0')
        $this->post(route('admin.categories.store'), [
            'name' => 'Kategori Nonaktif Form',
            'sort_order' => 1,
            'is_active' => '0',
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertFalse(
            Category::query()->where('slug', 'kategori-nonaktif-form')->firstOrFail()->is_active,
        );

        // Omitted field (normal HTML checkbox without hidden input)
        $this->post(route('admin.categories.store'), [
            'name' => 'Kategori Omitted',
            'sort_order' => 2,
        ])->assertRedirect(route('admin.categories.index'));

        $omitted = Category::query()->where('slug', 'kategori-omitted')->firstOrFail();
        $this->assertFalse($omitted->is_active);

        // Update to checked ('1')
        $this->put(route('admin.categories.update', $omitted), [
            'name' => 'Kategori Omitted',
            'slug' => 'kategori-omitted',
            'sort_order' => 2,
            'is_active' => '1',
        ])->assertRedirect(route('admin.categories.edit', $omitted));

        $this->assertTrue($omitted->fresh()->is_active);

        // Update to unchecked ('0')
        $this->put(route('admin.categories.update', $omitted), [
            'name' => 'Kategori Omitted',
            'slug' => 'kategori-omitted',
            'sort_order' => 2,
            'is_active' => '0',
        ])->assertRedirect(route('admin.categories.edit', $omitted));

        $this->assertFalse($omitted->fresh()->is_active);
    }

    public function test_category_search_escapes_like_wildcards_and_handles_empty_search(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        Category::factory()->create(['name' => 'Diskon 50% Spesial', 'slug' => 'diskon-50-spesial']);
        Category::factory()->create(['name' => 'Menu_Utama', 'slug' => 'menu-utama']);
        Category::factory()->create(['name' => 'Minuman Dingin', 'slug' => 'minuman-dingin']);

        // Literal '%' must only match the category containing '%'
        $this->get(route('admin.categories.index', ['q' => '50%']))
            ->assertOk()
            ->assertSee('Diskon 50% Spesial')
            ->assertDontSee('Minuman Dingin');

        // Literal '_' must only match 'Menu_Utama'
        $this->get(route('admin.categories.index', ['q' => 'Menu_']))
            ->assertOk()
            ->assertSee('Menu_Utama')
            ->assertDontSee('Minuman Dingin');

        // '%' alone must not match all rows as a wildcard
        $this->get(route('admin.categories.index', ['q' => '%']))
            ->assertOk()
            ->assertSee('Diskon 50% Spesial')
            ->assertDontSee('Minuman Dingin');

        // Empty search returns all
        $this->get(route('admin.categories.index', ['q' => '']))
            ->assertOk()
            ->assertSee('Diskon 50% Spesial')
            ->assertSee('Minuman Dingin');
    }
}
