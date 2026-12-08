<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_dashboard(): void
    {
        $this->withoutVite();

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_non_dev_admin_is_denied_even_in_local_environment(): void
    {
        $this->withoutVite();
        $this->app->detectEnvironment(fn () => 'local');
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');

        $otherUser = User::factory()->create([
            'email' => 'regular-user@example.test',
        ]);

        $this->actingAs($otherUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_non_local_environment_denies_even_matching_dev_admin_email_and_app_debug_true(): void
    {
        $this->withoutVite();
        $this->app->detectEnvironment(fn () => 'production');
        Config::set('app.debug', true);
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');

        $devUser = User::factory()->create([
            'email' => 'dev-admin@example.test',
        ]);

        $this->actingAs($devUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_local_dev_admin_can_access_dashboard_with_unavailable_catalog_tables(): void
    {
        $this->withoutVite();
        $this->app->detectEnvironment(fn () => 'local');
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');

        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');

        $password = 'VerySecretDevPass!23';
        $devUser = User::factory()->create([
            'name' => 'Dev Sandbox Admin',
            'email' => 'dev-admin@example.test',
            'password' => Hash::make($password),
            'remember_token' => 'sensitive-remember-token-xyz',
        ]);

        $response = $this->actingAs($devUser)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('noindex, nofollow', false);
        $response->assertSee('Ringkasan Katalog', false);
        $response->assertSee('Dev Sandbox Admin');
        $response->assertSee('Tabel produk belum tersedia');
        $response->assertDontSee('sensitive-remember-token-xyz');
        $response->assertDontSee($devUser->password);
    }

    public function test_dashboard_renders_exact_database_counts_and_empty_state_when_tables_exist(): void
    {
        $this->withoutVite();
        $this->app->detectEnvironment(fn () => 'local');
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');

        $devUser = User::factory()->create([
            'email' => 'dev-admin@example.test',
        ]);

        // Empty tables state first (using real migrated tables)
        $emptyResponse = $this->actingAs($devUser)->get(route('admin.dashboard'));
        $emptyResponse->assertOk();
        $emptyResponse->assertSee('Belum ada produk yang tersimpan di database.');

        // Seed real rows
        $activeCatId = DB::table('categories')->insertGetId([
            'name' => 'Kue Basah',
            'slug' => 'kue-basah',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $inactiveCatId = DB::table('categories')->insertGetId([
            'name' => 'Musiman',
            'slug' => 'musiman',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('products')->insert([
            [
                'category_id' => $activeCatId,
                'name' => 'Kue Lumpur',
                'slug' => 'kue-lumpur',
                'description' => 'Deskripsi Kue Lumpur',
                'price' => 5000,
                'is_available' => true,
                'is_published' => true,
                'archived_at' => null,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $activeCatId,
                'name' => 'Klepon Draf',
                'slug' => 'klepon-draf',
                'description' => 'Deskripsi Klepon Draf',
                'price' => 4000,
                'is_available' => true,
                'is_published' => false,
                'archived_at' => null,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $inactiveCatId,
                'name' => 'Produk Arsip',
                'slug' => 'produk-arsip',
                'description' => 'Deskripsi Produk Arsip',
                'price' => 10000,
                'is_available' => true,
                'is_published' => true,
                'archived_at' => now(),
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $activeCatId,
                'name' => 'Produk Dihapus',
                'slug' => 'produk-dihapus',
                'description' => 'Deskripsi Produk Dihapus',
                'price' => 8000,
                'is_available' => false,
                'is_published' => false,
                'archived_at' => null,
                'deleted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->actingAs($devUser)->get(route('admin.dashboard'));
        $response->assertOk();
        $response->assertSee('Kue Lumpur');
        $response->assertSee('Kue Basah');
        $response->assertDontSee('Produk Dihapus');
        $response->assertViewHas('productMetrics', [
            'total' => 4,
            'published' => 1,
            'draft' => 1,
            'archived' => 1,
            'soft_deleted' => 1,
        ]);
        $response->assertViewHas('categoryMetrics', [
            'total' => 2,
            'active' => 1,
        ]);
    }

    public function test_admin_public_preview_shows_return_to_dashboard_only_for_authorized_preview_sessions(): void
    {
        $this->withoutVite();

        // Guest cannot enter preview and does not see return control on public page
        $this->get(route('admin.preview-public'))->assertRedirect(route('admin.login'));
        $this->get(route('home'))->assertOk()->assertDontSee('Kembali ke Dashboard');

        $this->app->detectEnvironment(fn () => 'local');
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');

        // Unauthorized user cannot enter preview
        $otherUser = User::factory()->create(['email' => 'other@example.test']);
        $this->actingAs($otherUser)->get(route('admin.preview-public'))->assertForbidden();

        // Authorized local admin enters preview from dashboard
        $devUser = User::factory()->create(['email' => 'dev-admin@example.test']);
        $this->actingAs($devUser);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.preview-public'), false);

        // Ordinary public visit before clicking preview does not show return control
        $this->get(route('home'))->assertOk()->assertDontSee('Kembali ke Dashboard');

        // Clicking preview sets session flag and shows return control
        $this->get(route('admin.preview-public'))
            ->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Kembali ke Dashboard')
            ->assertSee(route('admin.dashboard'), false);

        // Returning to dashboard clears preview flag
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('home'))->assertOk()->assertDontSee('Kembali ke Dashboard');

        // Non-local environment hides return control even if session flag was set
        $this->get(route('admin.preview-public'))->assertRedirect(route('home'));
        $this->app->detectEnvironment(fn () => 'production');
        $this->get(route('home'))->assertOk()->assertDontSee('Kembali ke Dashboard');
        $this->get(route('admin.dashboard'))->assertForbidden();
    }
}
