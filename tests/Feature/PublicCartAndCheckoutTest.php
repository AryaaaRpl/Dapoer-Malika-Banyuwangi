<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class PublicCartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_cart_or_order_database_tables_exist(): void
    {
        $this->assertFalse(Schema::hasTable('carts'));
        $this->assertFalse(Schema::hasTable('cart_items'));
        $this->assertFalse(Schema::hasTable('orders'));
        $this->assertFalse(Schema::hasTable('order_items'));
    }

    public function test_cart_merges_duplicate_product_quantities_and_updates_totals_from_db(): void
    {
        $this->withoutVite();

        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Pecel Pitik',
            'price' => 30000,
            'is_published' => true,
            'is_available' => true,
        ]);

        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 3,
        ])->assertRedirect();

        $this->assertSame([
            $product->id => 5,
        ], session('dapoer_cart.items'));

        // Simulate price change in DB after item was added to session
        $product->update(['price' => 35000]);

        $cartResponse = $this->get(route('cart.index'));
        $cartResponse->assertOk();
        $cartResponse->assertSee('Pecel Pitik');
        $cartResponse->assertSee('Rp 35.000');
        $cartResponse->assertSee('Rp 175.000');
    }

    public function test_cart_revalidates_stale_items_and_blocks_checkout_until_removed(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');

        $category = Category::factory()->create(['is_active' => true]);
        $productA = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Sego Cawuk',
            'price' => 20000,
            'is_published' => true,
            'is_available' => true,
        ]);
        $productB = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Botok Tawon',
            'price' => 25000,
            'is_published' => true,
            'is_available' => true,
        ]);

        $this->post(route('cart.items.store'), ['product_id' => $productA->id, 'quantity' => 1]);
        $this->post(route('cart.items.store'), ['product_id' => $productB->id, 'quantity' => 2]);

        // Product B becomes unavailable
        $productB->update(['is_available' => false]);

        $cartResponse = $this->get(route('cart.index'));
        $cartResponse->assertOk();
        $cartResponse->assertSee('Stok produk ini sedang habis atau tidak tersedia.');
        $cartResponse->assertSee('Rp 20.000');

        // Checkout must be blocked while stale item remains
        $this->post(route('cart.checkout'), ['customer_name' => 'Siti'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart_error');

        // Removing stale item allows checkout to proceed
        $this->delete(route('cart.items.destroy', $productB->id))
            ->assertRedirect(route('cart.index'));

        $this->assertSame([$productA->id => 1], session('dapoer_cart.items'));
    }

    public function test_multi_product_whatsapp_checkout_renders_safe_template_and_preserves_cart(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');

        $orderContext = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        WhatsAppTemplate::factory()->active()->for($orderContext, 'context')->create([
            'body' => "Halo {{business_name}}, saya {{customer_name}} mau pesan:\n{{order_items}}\nTotal: {{order_total}}",
        ]);

        $category = Category::factory()->create(['is_active' => true]);
        $product1 = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Ayam Kesrut',
            'price' => 40000,
            'is_published' => true,
            'is_available' => true,
        ]);
        $product2 = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kopi Osing',
            'price' => 15000,
            'is_published' => true,
            'is_available' => true,
        ]);

        $this->post(route('cart.items.store'), ['product_id' => $product1->id, 'quantity' => 2]);
        $this->post(route('cart.items.store'), ['product_id' => $product2->id, 'quantity' => 1]);

        $response = $this->post(route('cart.checkout'), [
            'customer_name' => "Budi\nSantoso",
        ]);

        $response->assertOk();
        $response->assertSee('https://wa.me/6281234567890?text=', false);
        $response->assertSee('2x Ayam Kesrut (Rp 40.000) = Rp 80.000');
        $response->assertSee('1x Kopi Osing (Rp 15.000) = Rp 15.000');
        $response->assertSee('Total: Rp 95.000');
        $response->assertSee('Budi Santoso');

        // ADR-009: Cart is preserved after WhatsApp handoff generation
        $this->assertSame([
            $product1->id => 2,
            $product2->id => 1,
        ], session('dapoer_cart.items'));
    }

    public function test_checkout_handles_unconfigured_whatsapp_number_safely(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', null);

        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 20000,
            'is_published' => true,
            'is_available' => true,
        ]);

        $this->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);

        $cartResponse = $this->get(route('cart.index'));
        $cartResponse->assertOk();
        $cartResponse->assertSee('Nomor WhatsApp Resmi Belum Dikonfigurasi');

        $this->post(route('cart.checkout'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart_error');
    }

    public function test_cart_rejects_unavailable_or_unpublished_products_and_supports_update_and_clear(): void
    {
        $this->withoutVite();

        $category = Category::factory()->create(['is_active' => true]);
        $draft = Product::factory()->create([
            'category_id' => $category->id,
            'is_published' => false,
            'is_available' => true,
        ]);
        $active = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 10000,
            'is_published' => true,
            'is_available' => true,
        ]);

        $this->post(route('cart.items.store'), ['product_id' => $draft->id, 'quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('cart_error');

        $this->assertNull(session('dapoer_cart.items'));

        $this->post(route('cart.items.store'), ['product_id' => $active->id, 'quantity' => 1]);
        $this->patch(route('cart.items.update', $active->id), ['quantity' => 4])
            ->assertRedirect(route('cart.index'));
        $this->assertSame([$active->id => 4], session('dapoer_cart.items'));

        $this->delete(route('cart.clear'))->assertRedirect(route('cart.index'));
        $this->assertNull(session('dapoer_cart.items'));
    }

    public function test_single_product_cart_works_with_legacy_single_item_order_template(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');

        $orderContext = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        WhatsAppTemplate::factory()->active()->for($orderContext, 'context')->create([
            'body' => 'Halo {{business_name}}, pesan {{quantity}}x {{product_name}} ({{product_price}}). Total: {{order_total}}',
        ]);

        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Sego Tempong',
            'price' => 25000,
            'is_published' => true,
            'is_available' => true,
        ]);

        $this->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 2]);

        $response = $this->post(route('cart.checkout'));

        $response->assertOk();
        $response->assertSee('https://wa.me/6281234567890?text=', false);
        $response->assertSee('pesan 2x Sego Tempong (Rp 25.000). Total: Rp 50.000');
    }

    public function test_multi_product_cart_rejects_incompatible_legacy_template_and_preserves_cart(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');

        $orderContext = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        WhatsAppTemplate::factory()->active()->for($orderContext, 'context')->create([
            'body' => 'Halo {{business_name}}, pesan {{quantity}}x {{product_name}}. Total: {{order_total}}',
        ]);

        $category = Category::factory()->create(['is_active' => true]);
        $product1 = Product::factory()->create(['category_id' => $category->id, 'price' => 20000, 'is_published' => true, 'is_available' => true]);
        $product2 = Product::factory()->create(['category_id' => $category->id, 'price' => 15000, 'is_published' => true, 'is_available' => true]);

        $this->post(route('cart.items.store'), ['product_id' => $product1->id, 'quantity' => 1]);
        $this->post(route('cart.items.store'), ['product_id' => $product2->id, 'quantity' => 2]);

        $this->post(route('cart.checkout'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart_error');

        $this->assertSame([
            $product1->id => 1,
            $product2->id => 2,
        ], session('dapoer_cart.items'));
    }

    public function test_checkout_rejects_missing_active_order_template_and_preserves_cart(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');
        WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);

        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['category_id' => $category->id, 'price' => 20000, 'is_published' => true, 'is_available' => true]);

        $this->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->post(route('cart.checkout'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart_error');

        $this->assertSame([$product->id => 1], session('dapoer_cart.items'));
    }

    public function test_whatsapp_url_length_boundary_at_below_and_above_limit_with_unicode(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');
        Config::set('whatsapp.business_name', 'Dapoer Malika Banyuwangi');

        $orderContext = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        WhatsAppTemplate::factory()->active()->for($orderContext, 'context')->create([
            'body' => "Halo {{business_name}}\n{{order_items}}\nTotal: {{order_total}}",
        ]);

        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Sambal Tempong Pedas 🌶️',
            'price' => 25000,
            'is_published' => true,
            'is_available' => true,
        ]);

        $this->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);

        $expectedText = "Halo Dapoer Malika Banyuwangi\n- 1x Sambal Tempong Pedas 🌶️ (Rp 25.000) = Rp 25.000\nTotal: Rp 25.000";
        $exactUrlLength = strlen('https://wa.me/6281234567890?text=' . rawurlencode($expectedText));

        // Below limit -> succeeds
        Config::set('whatsapp.max_url_length', $exactUrlLength + 10);
        $this->post(route('cart.checkout'))->assertOk();

        // At exact limit -> succeeds
        Config::set('whatsapp.max_url_length', $exactUrlLength);
        $this->post(route('cart.checkout'))->assertOk();

        // Above limit (exactLength - 1) -> rejected cleanly & cart preserved
        Config::set('whatsapp.max_url_length', $exactUrlLength - 1);
        $this->post(route('cart.checkout'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart_error');

        $this->assertSame([$product->id => 1], session('dapoer_cart.items'));
    }

    public function test_cart_checkout_succeeds_when_optional_customer_name_is_omitted_and_rejects_single_product_vars_on_multi_item_cart(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');
        Config::set('whatsapp.business_name', 'Dapoer Malika Banyuwangi');

        $orderContext = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        $template = WhatsAppTemplate::factory()->active()->for($orderContext, 'context')->create([
            'body' => "Halo {{business_name}}\nPemesan: {{customer_name}}\n{{order_items}}\nTotal: {{order_total}}",
        ]);

        $category = Category::factory()->create(['is_active' => true]);
        $product1 = Product::factory()->for($category, 'category')->published()->create(['price' => 20000, 'is_available' => true]);
        $product2 = Product::factory()->for($category, 'category')->published()->create(['price' => 15000, 'is_available' => true]);

        $this->post(route('cart.items.store'), ['product_id' => $product1->id, 'quantity' => 1]);
        $this->post(route('cart.items.store'), ['product_id' => $product2->id, 'quantity' => 2]);

        // Omitted customer_name must succeed cleanly without leaking {{customer_name}}
        $okResponse = $this->post(route('cart.checkout'), ['customer_name' => '']);
        $okResponse->assertOk();
        $okResponse->assertSee('https://wa.me/6281234567890?text=', false);
        $okResponse->assertDontSee('{{customer_name}}', false);
        $okResponse->assertSee('Rp 50.000');

        // Multi-item cart must explicitly reject order template containing single-product variables
        $template->update([
            'body' => 'Halo {{business_name}}, {{product_name}} x{{quantity}}: {{order_items}} ({{order_total}})',
        ]);

        $this->post(route('cart.checkout'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart_error');
    }

    public function test_checkout_handles_corrupted_session_cart_data_and_missing_active_template_with_safe_indonesian_error(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');
        Config::set('whatsapp.business_name', 'Dapoer Malika Banyuwangi');

        // Corrupted session cart payload must be safely ignored/blocked
        $this->withSession([
            'dapoer_cart.items' => [
                'invalid-key' => 'abc',
                999999 => -2,
            ],
        ])->get(route('cart.index'))->assertOk();

        $this->withSession([
            'dapoer_cart.items' => [
                'invalid-key' => 'abc',
                999999 => 2,
            ],
        ])->post(route('cart.checkout'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart_error');

        $this->delete(route('cart.clear'))->assertRedirect(route('cart.index'));

        // Valid item with missing active order template must return safe Indonesian error (no raw English domain string)
        $orderContext = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->for($category, 'category')->published()->create([
            'name' => 'Rujak Soto',
            'price' => 28000,
            'is_available' => true,
        ]);

        // Tampered browser price/total fields must be ignored
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 1,
        ])->assertRedirect();

        $this->post(route('cart.checkout'), [
            'customer_name' => 'Rina',
            'order_total' => 'Rp 1',
        ])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart_error', 'Pemesanan melalui WhatsApp belum dapat diproses saat ini.');

        // Once active order template exists, checkout uses strictly server-derived DB price & total
        WhatsAppTemplate::factory()->active()->for($orderContext, 'context')->create([
            'body' => 'Halo {{business_name}}, {{customer_name}}: {{order_items}} Total: {{order_total}}',
        ]);

        $this->post(route('cart.checkout'), [
            'customer_name' => 'Rina',
            'order_total' => 'Rp 1',
        ])
            ->assertOk()
            ->assertSee('Rp 56.000')
            ->assertDontSee('Rp 1<', false);
    }

    public function test_checkout_catches_unexpected_exceptions_logs_internally_and_hides_raw_error_details(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');

        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->for($category, 'category')->published()->create([
            'price' => 25000,
            'is_available' => true,
        ]);

        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect();

        Log::shouldReceive('error')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $message === 'Unexpected error during WhatsApp cart checkout.'
                && ($context['exception'] ?? null) === RuntimeException::class);

        DB::listen(function (): void {
            throw new RuntimeException('SQLSTATE[HY000]: sensitive internal database detail');
        });

        $this->post(route('cart.checkout'), ['customer_name' => 'Rahasia'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart_error', 'Pemesanan melalui WhatsApp belum dapat diproses saat ini. Silakan coba lagi.');
    }
}
