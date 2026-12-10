<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\WhatsAppSetting;
use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateContext;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WhatsAppTemplateContextSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class AdminWhatsAppManagementTest extends TestCase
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

    public function test_guest_and_unauthorized_users_cannot_access_whatsapp_admin_routes(): void
    {
        $this->withoutVite();

        $this->get(route('admin.whatsapp-templates.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.whatsapp-settings.index'))->assertRedirect(route('admin.login'));

        $this->app->detectEnvironment(fn () => 'local');
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');
        $other = User::factory()->create(['email' => 'other@example.test']);

        $this->actingAs($other)->get(route('admin.whatsapp-templates.index'))->assertForbidden();
        $this->actingAs($other)->get(route('admin.whatsapp-settings.index'))->assertForbidden();
    }

    public function test_admin_can_create_preview_activate_and_protect_active_whatsapp_templates(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();
        $this->seed(WhatsAppTemplateContextSeeder::class);

        $orderContext = WhatsAppTemplateContext::query()->where('context_key', 'order')->firstOrFail();

        $this->get(route('admin.whatsapp-templates.index'))
            ->assertOk()
            ->assertSee('Pesanan Pelanggan')
            ->assertSee('Belum ada template untuk jenis pesan ini.');

        // Reject invalid placeholder / executable Blade syntax
        $this->post(route('admin.whatsapp-templates.store'), [
            'context_id' => $orderContext->id,
            'name' => 'Template Berbahaya',
            'body' => 'Halo {{unknown_var}} {!! $hack !!}',
        ])->assertSessionHasErrors('body');

        // First template in empty context auto-activates
        $this->post(route('admin.whatsapp-templates.store'), [
            'context_id' => $orderContext->id,
            'name' => 'Order Default',
            'body' => 'Halo {{business_name}}, saya {{customer_name}} pesan {{order_items}} total {{order_total}}.',
        ])->assertSessionHasNoErrors();

        $first = WhatsAppTemplate::query()->where('name', 'Order Default')->firstOrFail();
        $this->assertTrue($first->is_active);

        // Active template cannot be deleted directly
        $this->delete(route('admin.whatsapp-templates.destroy', $first))
            ->assertSessionHasErrors('template');
        $this->assertDatabaseHas('whatsapp_templates', ['id' => $first->id]);

        // Preview renders plain text with sample data
        $this->postJson(route('admin.whatsapp-templates.preview'), [
            'context_id' => $orderContext->id,
            'body' => 'Halo {{business_name}}, total {{order_total}}',
        ])
            ->assertOk()
            ->assertJsonFragment(['preview' => 'Halo Dapoer Malika Banyuwangi, total Rp 82.000']);

        // Second template defaults to inactive, then atomic activation replaces first
        $this->post(route('admin.whatsapp-templates.store'), [
            'context_id' => $orderContext->id,
            'name' => 'Order Baru',
            'body' => 'Pesanan {{business_name}}: {{order_items}} ({{order_total}})',
        ])->assertSessionHasNoErrors();

        $second = WhatsAppTemplate::query()->where('name', 'Order Baru')->firstOrFail();
        $this->assertFalse($second->is_active);

        $this->patch(route('admin.whatsapp-templates.activate', $second))
            ->assertSessionHasNoErrors();

        $this->assertFalse($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);

        // Now first (inactive) can be deleted
        $this->delete(route('admin.whatsapp-templates.destroy', $first))
            ->assertRedirect(route('admin.whatsapp-templates.index'));
        $this->assertDatabaseMissing('whatsapp_templates', ['id' => $first->id]);
    }

    public function test_whatsapp_settings_displays_unconfigured_state_safely_and_validates_e164(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();
        Config::set('whatsapp.business_number', null);

        $this->get(route('admin.whatsapp-settings.index'))
            ->assertOk()
            ->assertSee('Belum dikonfigurasi')
            ->assertSee('+62')
            ->assertSee('OQ-001');

        // Reject local 08... format on raw E.164 validator endpoint
        $this->post(route('admin.whatsapp-settings.validate'), [
            'phone_number' => '08123456789',
        ])->assertSessionHasErrors('phone_number');

        // Accept valid E.164 format without mutating config
        $this->post(route('admin.whatsapp-settings.validate'), [
            'phone_number' => '+62 812-3456-789',
        ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('validated_number', '628123456789');

        $this->assertNull(config('whatsapp.business_number'));
    }

    public function test_authorized_admin_can_save_and_update_singleton_whatsapp_number_and_unauthorized_is_blocked(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', null);

        // Guest and unauthorized user cannot update settings
        $this->put(route('admin.whatsapp-settings.update'), ['phone_number' => '81234567890'])
            ->assertRedirect(route('admin.login'));

        $this->app->detectEnvironment(fn () => 'local');
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');
        $other = User::factory()->create(['email' => 'other@example.test']);
        $this->actingAs($other)
            ->withSession(['_token' => 'test-csrf-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-csrf-token')
            ->put(route('admin.whatsapp-settings.update'), ['phone_number' => '81234567890'])
            ->assertForbidden();

        // Authorized local admin
        $this->actingAsLocalDevAdmin();

        // Reject invalid inputs
        foreach (['', 'abc', '+60123456789', '81234', '81234567890123456'] as $invalid) {
            $this->put(route('admin.whatsapp-settings.update'), ['phone_number' => $invalid])
                ->assertSessionHasErrors('phone_number');
        }
        $this->assertSame(0, WhatsAppSetting::query()->count());

        // Save national number without leading zero
        $this->put(route('admin.whatsapp-settings.update'), ['phone_number' => '81234567890'])
            ->assertRedirect(route('admin.whatsapp-settings.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, WhatsAppSetting::query()->count());
        $this->assertSame('6281234567890', WhatsAppSetting::query()->firstOrFail()->phone_number);

        $this->get(route('admin.whatsapp-settings.index'))
            ->assertOk()
            ->assertSee('Terkonfigurasi')
            ->assertSee('6281234567890')
            ->assertSee('value="81234567890"', false);

        // Update with +62 format -> replaces singleton record without creating duplicate
        $this->put(route('admin.whatsapp-settings.update'), ['phone_number' => '+62 856-7890-1234'])
            ->assertRedirect(route('admin.whatsapp-settings.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, WhatsAppSetting::query()->count());
        $this->assertSame('6285678901234', WhatsAppSetting::query()->firstOrFail()->phone_number);
    }

    public function test_configured_db_whatsapp_number_drives_all_public_whatsapp_entrypoints(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', null);

        $this->seed(WhatsAppTemplateContextSeeder::class);
        foreach (['general_contact', 'product_inquiry', 'availability_inquiry', 'order'] as $key) {
            $ctx = WhatsAppTemplateContext::query()->where('context_key', $key)->firstOrFail();
            WhatsAppTemplate::factory()->active()->for($ctx, 'context')->create([
                'body' => $key === 'order'
                    ? 'Halo {{business_name}}, pesan {{order_items}} total {{order_total}}'
                    : ($key === 'general_contact'
                        ? 'Halo Dapoer Malika Banyuwangi'
                        : 'Halo {{business_name}}, tanya {{product_name}} ({{product_price}})'),
            ]);
        }

        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->for($category, 'category')->published()->create([
            'name' => 'Kue Lumpur',
            'slug' => 'kue-lumpur',
            'price' => 10000,
            'is_available' => true,
        ]);

        // Before configuration: no wa.me links generated anywhere
        $this->get(route('home'))->assertOk()->assertDontSee('https://wa.me/', false);
        $this->get(route('products.show', $product->slug))->assertOk()->assertDontSee('https://wa.me/', false);

        // Configure number via admin endpoint
        $this->actingAsLocalDevAdmin();
        $this->put(route('admin.whatsapp-settings.update'), ['phone_number' => '81234567890'])
            ->assertSessionHasNoErrors();

        // Public endpoints now use 6281234567890
        $this->get(route('home'))->assertOk()->assertSee('https://wa.me/6281234567890?text=', false);
        $this->get(route('products.show', $product->slug))->assertOk()->assertSee('https://wa.me/6281234567890?text=', false);

        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->post(route('cart.checkout'))
            ->assertOk()
            ->assertSee('https://wa.me/6281234567890?text=', false);
    }

    public function test_whatsapp_settings_enforces_database_singleton_key_and_preserves_label_on_repeated_saves(): void
    {
        $service = app(WhatsAppSettingsService::class);

        $first = $service->saveBusinessNumber('81234567890');
        $this->assertSame(WhatsAppSetting::SINGLETON_KEY, $first->setting_key);
        $this->assertSame('6281234567890', $first->phone_number);

        // Customize label to verify subsequent updates preserve unrelated fields
        $first->update(['label' => 'Toko Pusat']);

        $second = $service->saveBusinessNumber('+62 856-7890-1234');
        $this->assertSame($first->id, $second->id);
        $this->assertSame('Toko Pusat', $second->label);
        $this->assertSame('6285678901234', $second->phone_number);
        $this->assertSame(1, WhatsAppSetting::query()->count());

        // Direct duplicate singleton_key insertion must be rejected by DB unique constraint
        $this->expectException(QueryException::class);
        WhatsAppSetting::create([
            'setting_key' => WhatsAppSetting::SINGLETON_KEY,
            'label' => 'Duplikat',
            'phone_number' => '6289999999999',
        ]);
    }

    public function test_singleton_key_migration_preserves_single_existing_row_and_rejects_multiple_rows(): void
    {
        $migration = require database_path('migrations/2026_12_06_000002_add_singleton_key_to_whatsapp_settings_table.php');

        // Roll back only the additive singleton_key migration cleanly
        $migration->down();
        $this->assertFalse(Schema::hasColumn('whatsapp_settings', 'setting_key'));

        // Single existing record upgrades safely and preserves phone_number + label
        DB::table('whatsapp_settings')->insert([
            'label' => 'Nomor Lama',
            'phone_number' => '6281112223334',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration->up();
        $this->assertTrue(Schema::hasColumn('whatsapp_settings', 'setting_key'));
        $this->assertDatabaseHas('whatsapp_settings', [
            'setting_key' => WhatsAppSetting::SINGLETON_KEY,
            'label' => 'Nomor Lama',
            'phone_number' => '6281112223334',
        ]);

        // Multiple existing rows must fail explicitly without discarding data
        $migration->down();
        DB::table('whatsapp_settings')->insert([
            'label' => 'Nomor Kedua',
            'phone_number' => '6285556667778',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $this->expectException(RuntimeException::class);
            $migration->up();
        } finally {
            $this->assertSame(2, DB::table('whatsapp_settings')->count());
        }
    }

    public function test_whatsapp_template_get_pages_do_not_write_to_database_and_render_seeded_contexts(): void
    {
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $this->assertSame(0, WhatsAppTemplateContext::query()->count());

        // HTTP GET must not write or seed contexts into the database (WA-C0-004)
        $this->get(route('admin.whatsapp-templates.index'))
            ->assertOk()
            ->assertSee('Belum ada jenis pesan WhatsApp yang tersedia')
            ->assertDontSee('db:seed');

        $this->get(route('admin.whatsapp-templates.create'))
            ->assertOk()
            ->assertSee('Jenis pesan WhatsApp belum tersedia')
            ->assertDontSee('db:seed');

        $this->assertSame(0, WhatsAppTemplateContext::query()->count());

        // Explicit DatabaseSeeder provisions contexts idempotently
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(4, WhatsAppTemplateContext::query()->count());

        $this->get(route('admin.whatsapp-templates.index'))
            ->assertOk()
            ->assertSee('Pesanan Pelanggan')
            ->assertSee('Daftar Menu Pesanan')
            ->assertDontSee('db:seed');

        $this->get(route('admin.whatsapp-templates.create'))
            ->assertOk()
            ->assertSee('Sisipkan Data Otomatis')
            ->assertSee('Daftar Menu Pesanan')
            ->assertSee('Total Harga Pesanan');
    }

    public function test_admin_receives_indonesian_validation_errors_and_preview_url_metrics(): void
    {
        $this->seed(WhatsAppTemplateContextSeeder::class);
        $this->actingAsLocalDevAdmin();

        $orderContext = WhatsAppTemplateContext::query()->where('context_key', 'order')->firstOrFail();

        $this->post(route('admin.whatsapp-templates.store'), [
            'context_id' => $orderContext->id,
            'name' => 'Template Kurung Rusak',
            'body' => 'Halo {broken',
        ])->assertSessionHasErrors('body');

        $this->postJson(route('admin.whatsapp-templates.preview'), [
            'context_id' => $orderContext->id,
            'body' => 'Halo {broken',
        ])->assertStatus(422)
            ->assertJsonPath('errors.body.0', 'Ada tanda kurung kurawal "{" atau "}" yang tidak lengkap di dalam pesan. Hapus tanda kurung yang rusak, lalu gunakan tombol sisipkan data otomatis.');

        $this->postJson(route('admin.whatsapp-templates.preview'), [
            'context_id' => $orderContext->id,
            'body' => "Halo {{business_name}},\n{{order_items}}\nTotal: {{order_total}}",
        ])->assertOk()
            ->assertJsonStructure(['preview', 'warnings', 'length', 'char_count', 'url_length', 'max_url_length', 'url_exceeds_limit'])
            ->assertJsonPath('url_exceeds_limit', false);
    }

    public function test_order_template_with_single_product_only_variables_cannot_be_activated(): void
    {
        $this->seed(WhatsAppTemplateContextSeeder::class);
        $this->actingAsLocalDevAdmin();

        $orderContext = WhatsAppTemplateContext::query()->where('context_key', 'order')->firstOrFail();

        // Attempting direct activation on store is blocked
        $this->post(route('admin.whatsapp-templates.store'), [
            'context_id' => $orderContext->id,
            'name' => 'Order 1 Menu Langsung Aktif',
            'body' => 'Pesan {{product_name}} jumlah {{quantity}}',
            'activate_now' => '1',
        ])->assertSessionHasErrors('body');

        // Saving as draft succeeds and explicitly explains why auto-activation was skipped (WA-C0-003)
        $this->post(route('admin.whatsapp-templates.store'), [
            'context_id' => $orderContext->id,
            'name' => 'Order 1 Menu Draf',
            'body' => 'Pesan {{product_name}} jumlah {{quantity}}',
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Template "Order 1 Menu Draf" disimpan sebagai draf, tetapi belum diaktifkan otomatis.')
            ->assertSessionHas('warning');

        $draft = WhatsAppTemplate::query()->where('name', 'Order 1 Menu Draf')->firstOrFail();
        $this->assertFalse($draft->is_active);

        // Activating the incompatible draft is blocked
        $this->patch(route('admin.whatsapp-templates.activate', $draft))
            ->assertSessionHasErrors('template');

        $this->assertFalse($draft->fresh()->is_active);
    }

    public function test_lifecycle_errors_for_deleting_active_template_are_mapped_to_indonesian(): void
    {
        $this->seed(WhatsAppTemplateContextSeeder::class);
        $this->actingAsLocalDevAdmin();

        $orderContext = WhatsAppTemplateContext::query()->where('context_key', 'order')->firstOrFail();
        $active = WhatsAppTemplate::factory()->active()->for($orderContext, 'context')->create([
            'name' => 'Order Aktif',
            'body' => 'Pesanan {{business_name}}: {{order_items}} ({{order_total}})',
        ]);

        $this->delete(route('admin.whatsapp-templates.destroy', $active))
            ->assertSessionHasErrors([
                'template' => 'Template yang sedang aktif tidak dapat dihapus. Aktifkan template lain terlebih dahulu sebelum menghapus template ini.',
            ]);

        $this->assertDatabaseHas('whatsapp_templates', ['id' => $active->id, 'is_active' => true]);
    }

    public function test_store_creates_template_normally_and_handles_duplicate_name_race_condition_safely(): void
    {
        $this->seed(WhatsAppTemplateContextSeeder::class);
        $this->actingAsLocalDevAdmin();

        $orderContext = WhatsAppTemplateContext::query()->where('context_key', 'order')->firstOrFail();

        // Normal creation succeeds
        $this->post(route('admin.whatsapp-templates.store'), [
            'context_id' => $orderContext->id,
            'name' => 'Order Normal',
            'body' => 'Pesanan {{business_name}}: {{order_items}} ({{order_total}})',
        ])->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('whatsapp_templates', [
            'context_id' => $orderContext->id,
            'name' => 'Order Normal',
            'is_active' => true,
        ]);

        // Ordinary duplicate template name is rejected by FormRequest validation
        $ordinaryDuplicate = $this->from(route('admin.whatsapp-templates.create'))
            ->post(route('admin.whatsapp-templates.store'), [
                'context_id' => $orderContext->id,
                'name' => 'Order Normal',
                'body' => 'Pesanan {{business_name}}: {{order_items}} ({{order_total}})',
            ]);

        $ordinaryDuplicate->assertRedirect(route('admin.whatsapp-templates.create'))
            ->assertSessionHasErrors([
                'name' => 'Nama template ini sudah digunakan untuk jenis pesan yang sama. Gunakan nama lain.',
            ])
            ->assertSessionHasInput('name', 'Order Normal');

        // Simulate concurrent duplicate insert arriving after FormRequest validation passes
        $raceTriggered = false;
        WhatsAppTemplate::creating(function (WhatsAppTemplate $model) use (&$raceTriggered): void {
            if (! $raceTriggered && $model->name === 'Order Balapan') {
                $raceTriggered = true;
                DB::table('whatsapp_templates')->insert([
                    'context_id' => $model->context_id,
                    'name' => $model->name,
                    'body' => $model->body,
                    'is_active' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $response = $this->from(route('admin.whatsapp-templates.create'))
            ->post(route('admin.whatsapp-templates.store'), [
                'context_id' => $orderContext->id,
                'name' => 'Order Balapan',
                'body' => 'Pesanan {{business_name}}: {{order_items}} ({{order_total}})',
            ]);

        $this->assertTrue($raceTriggered);
        $response->assertRedirect(route('admin.whatsapp-templates.create'))
            ->assertSessionHasErrors([
                'name' => 'Nama template ini sudah digunakan untuk jenis pesan yang sama. Gunakan nama lain.',
            ])
            ->assertSessionHasInput('name', 'Order Balapan')
            ->assertSessionHasInput('body', 'Pesanan {{business_name}}: {{order_items}} ({{order_total}})');

        $nameError = session('errors')->first('name');
        $this->assertStringNotContainsString('SQLSTATE', $nameError);
        $this->assertStringNotContainsString('uq_wa_templates_context_name', $nameError);
        $this->assertStringNotContainsString('UNIQUE constraint', $nameError);
    }

    public function test_store_converts_mysql_duplicate_name_query_exception_into_safe_validation_error(): void
    {
        $this->seed(WhatsAppTemplateContextSeeder::class);
        $this->actingAsLocalDevAdmin();

        $orderContext = WhatsAppTemplateContext::query()->where('context_key', 'order')->firstOrFail();

        WhatsAppTemplate::creating(function (): void {
            $pdoException = new \PDOException("SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '1-Order MySQL' for key 'whatsapp_templates.uq_wa_templates_context_name'");
            $pdoException->errorInfo = ['23000', 1062, "Duplicate entry '1-Order MySQL' for key 'whatsapp_templates.uq_wa_templates_context_name'"];

            throw new QueryException('mysql', 'insert into `whatsapp_templates` ...', [], $pdoException);
        });

        $response = $this->from(route('admin.whatsapp-templates.create'))
            ->post(route('admin.whatsapp-templates.store'), [
                'context_id' => $orderContext->id,
                'name' => 'Order MySQL',
                'body' => 'Pesanan {{business_name}}: {{order_items}} ({{order_total}})',
            ]);

        $response->assertRedirect(route('admin.whatsapp-templates.create'))
            ->assertSessionHasErrors([
                'name' => 'Nama template ini sudah digunakan untuk jenis pesan yang sama. Gunakan nama lain.',
            ])
            ->assertSessionHasInput('name', 'Order MySQL');
    }

    public function test_store_does_not_swallow_unrelated_database_exceptions(): void
    {
        $this->seed(WhatsAppTemplateContextSeeder::class);
        $this->actingAsLocalDevAdmin();

        $orderContext = WhatsAppTemplateContext::query()->where('context_key', 'order')->firstOrFail();

        WhatsAppTemplate::creating(function (): void {
            $pdoException = new \PDOException('SQLSTATE[HY000]: General error: simulated disk failure');
            $pdoException->errorInfo = ['HY000', 1, 'simulated disk failure'];

            throw new QueryException('sqlite', 'insert into whatsapp_templates ...', [], $pdoException);
        });

        $this->withoutExceptionHandling();
        $this->expectException(QueryException::class);

        $this->post(route('admin.whatsapp-templates.store'), [
            'context_id' => $orderContext->id,
            'name' => 'Order Gagal DB',
            'body' => 'Pesanan {{business_name}}: {{order_items}} ({{order_total}})',
        ]);
    }

    public function test_store_rethrows_unrelated_sqlstate_23000_integrity_exceptions(): void
    {
        $this->seed(WhatsAppTemplateContextSeeder::class);
        $this->actingAsLocalDevAdmin();

        $orderContext = WhatsAppTemplateContext::query()->where('context_key', 'order')->firstOrFail();

        WhatsAppTemplate::creating(function (): void {
            $pdoException = new \PDOException("SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '1' for key 'whatsapp_templates.uq_wa_templates_active_context'");
            $pdoException->errorInfo = ['23000', 1062, "Duplicate entry '1' for key 'whatsapp_templates.uq_wa_templates_active_context'"];

            throw new QueryException('mysql', 'insert into `whatsapp_templates` ...', [], $pdoException);
        });

        $this->withoutExceptionHandling();
        $this->expectException(QueryException::class);

        $this->post(route('admin.whatsapp-templates.store'), [
            'context_id' => $orderContext->id,
            'name' => 'Order Integritas Lain',
            'body' => 'Pesanan {{business_name}}: {{order_items}} ({{order_total}})',
        ]);
    }
}
