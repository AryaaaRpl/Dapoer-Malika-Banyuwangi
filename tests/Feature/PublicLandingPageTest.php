<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateContext;
use App\Services\WhatsApp\WhatsAppCustomerInput;
use App\Services\WhatsApp\WhatsAppLinkGenerator;
use App\Services\WhatsApp\WhatsAppProductProviderInterface;
use App\Services\WhatsApp\WhatsAppProductSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class PublicLandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_semantic_html_seo_and_empty_products_state(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', null);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('<header', false);
        $response->assertSee('<nav', false);
        $response->assertSee('<main', false);
        $response->assertSee('<section', false);
        $response->assertSee('<footer', false);
        $response->assertSee('<meta name="description"', false);
        $response->assertSee('<link rel="canonical"', false);
        $response->assertSee('<meta property="og:title"', false);
        $response->assertSee('Dapoer Malika Banyuwangi');
        $response->assertSee('Katalog Produk Sedang Dipersiapkan');
        $response->assertDontSee('https://wa.me/', false);
    }

    public function test_landing_page_shows_whatsapp_cta_only_when_configured_and_active_template_exists(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');
        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        WhatsAppTemplate::factory()->active()->for($context, 'context')->create([
            'body' => 'Halo Dapoer Malika Banyuwangi',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('https://wa.me/6281234567890?text=Halo%20Dapoer%20Malika%20Banyuwangi', false);
    }

    public function test_landing_page_json_ld_escapes_script_breakout_and_remains_valid_json(): void
    {
        $this->withoutVite();
        $hostileName = 'Dapoer </script><script>alert(1)</script> & "Malika" \'Banyuwangi\'';
        Config::set('whatsapp.business_name', $hostileName);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee('</script><script>alert(1)</script>', false);

        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);

        $decoded = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($hostileName, $decoded['name']);
    }

    public function test_landing_page_general_contact_renders_pending_business_name_and_omitted_optional_customer_name(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');
        Config::set('whatsapp.business_name', 'Dapoer Malika Banyuwangi');

        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        WhatsAppTemplate::factory()->active()->for($context, 'context')->create([
            'body' => 'Halo {{business_name}}! Saya {{customer_name}}',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('https://wa.me/6281234567890?text=Halo%20Dapoer%20Malika%20Banyuwangi%21%20Saya', false);
        $response->assertDontSee('{{business_name}}', false);
        $response->assertDontSee('{{customer_name}}', false);
    }

    public function test_landing_page_hides_whatsapp_cta_safely_when_general_contact_template_is_missing(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');
        WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('WhatsApp segera tersedia');
        $response->assertDontSee('https://wa.me/', false);
    }

    public function test_landing_page_featured_product_cta_matches_whatsapp_link_generator_parity(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');
        Config::set('whatsapp.business_name', 'Dapoer Malika Banyuwangi');

        $productCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'product_inquiry']);
        WhatsAppTemplate::factory()->active()->for($productCtx, 'context')->create([
            'body' => 'Tanya {{product_name}} ({{product_price}})',
        ]);

        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->for($category, 'category')->published()->create([
            'name' => 'Ayam Kesrut Spesial',
            'price' => 32000,
            'is_featured' => true,
            'is_available' => true,
        ]);

        $expected = app(WhatsAppLinkGenerator::class)->generate(
            context: 'product_inquiry',
            input: new WhatsAppCustomerInput(productId: $product->id),
            allowPending: true,
            allowConditional: true,
        );

        $this->assertTrue($expected->isSuccess);
        $this->assertNotNull($expected->url);

        $response = $this->get(route('home'));

        $response->assertOk();
        $featuredProducts = $response->viewData('featuredProducts');
        $this->assertCount(1, $featuredProducts);
        $this->assertSame($expected->url, $featuredProducts[0]['inquiry_url']);
    }

    public function test_landing_page_aggregates_cta_warnings_and_preserves_primary_template_on_fallback_exception(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');
        Log::spy();

        $generalCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        WhatsAppTemplate::factory()->active()->for($generalCtx, 'context')->create([
            'body' => 'Halo {{business_name}}',
        ]);
        $primaryCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'product_inquiry']);
        $primaryTemplate = WhatsAppTemplate::factory()->active()->for($primaryCtx, 'context')->create([
            'body' => 'Tanya {{product_name}} ({{product_price}})',
        ]);
        $fallbackCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'availability_inquiry']);
        WhatsAppTemplate::factory()->active()->for($fallbackCtx, 'context')->create([
            'body' => 'Cek stok {{product_name}}',
        ]);

        $category = Category::factory()->create(['is_active' => true]);
        $okProduct = Product::factory()->for($category, 'category')->published()->create([
            'name' => 'Nasi Tempong',
            'price' => 25000,
            'is_featured' => true,
        ]);
        $failingProduct1 = Product::factory()->for($category, 'category')->published()->create([
            'name' => 'Produk Bermasalah 1',
            'price' => 15000,
            'is_featured' => true,
        ]);
        $failingProduct2 = Product::factory()->for($category, 'category')->published()->create([
            'name' => 'Produk Bermasalah 2',
            'price' => 18000,
            'is_featured' => true,
        ]);

        $this->app->bind(WhatsAppProductProviderInterface::class, function () use ($okProduct, $failingProduct1, $failingProduct2) {
            return new class($okProduct->id, [$failingProduct1->id, $failingProduct2->id]) implements WhatsAppProductProviderInterface {
                /** @param list<int> $failingIds */
                public function __construct(private int $okId, private array $failingIds) {}

                public function findPublishedById(int $productId): ?WhatsAppProductSnapshot
                {
                    if (in_array($productId, $this->failingIds, true)) {
                        throw new RuntimeException('Simulated lookup failure');
                    }

                    if ($productId === $this->okId) {
                        return new WhatsAppProductSnapshot($productId, 'Nasi Tempong', 25000, isAvailable: true, isPublished: true);
                    }

                    return null;
                }
            };
        });

        $response = $this->get(route('home'));

        $response->assertOk();
        $featuredProducts = $response->viewData('featuredProducts');
        $okItem = collect($featuredProducts)->firstWhere('id', $okProduct->id);
        $this->assertNotNull($okItem);
        $this->assertSame(
            'https://wa.me/6281234567890?text=' . rawurlencode('Tanya Nasi Tempong (Rp 25.000)'),
            $okItem['inquiry_url'],
        );
        $this->assertDatabaseHas('whatsapp_templates', [
            'id' => $primaryTemplate->id,
            'is_active' => true,
        ]);

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context) use ($failingProduct1, $failingProduct2): bool {
                return str_contains($message, 'Failed to generate landing WhatsApp CTA URL')
                    && ($context['failed_count'] ?? null) === 2
                    && in_array($failingProduct1->id, $context['product_ids'] ?? [], true)
                    && in_array($failingProduct2->id, $context['product_ids'] ?? [], true);
            });
    }

    public function test_landing_page_query_count_remains_bounded_as_featured_products_grow(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');

        $productCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'product_inquiry']);
        WhatsAppTemplate::factory()->active()->for($productCtx, 'context')->create([
            'body' => 'Tanya {{product_name}}',
        ]);

        $category = Category::factory()->create(['is_active' => true]);
        Product::factory()->for($category, 'category')->published()->create([
            'is_featured' => true,
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('home'))->assertOk();
        $queriesWithOne = count(DB::getQueryLog());
        DB::disableQueryLog();

        Product::factory()->count(4)->for($category, 'category')->published()->create([
            'is_featured' => true,
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('home'))->assertOk();
        $queriesWithFive = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual($queriesWithOne + 20, $queriesWithFive);
    }
}
