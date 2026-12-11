<?php

namespace Tests\Unit;

use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateContext;
use App\Services\WhatsApp\NullWhatsAppProductProvider;
use App\Services\WhatsApp\TemplateLifecycleService;
use App\Services\WhatsApp\TemplateRenderer;
use App\Services\WhatsApp\TemplateValidator;
use App\Services\WhatsApp\WhatsAppCustomerInput;
use App\Services\WhatsApp\WhatsAppLinkGenerator;
use App\Services\WhatsApp\WhatsAppLinkResult;
use App\Services\WhatsApp\WhatsAppPhoneNormalizer;
use App\Services\WhatsApp\WhatsAppProductProviderInterface;
use App\Services\WhatsApp\WhatsAppProductSnapshot;
use App\Services\WhatsApp\WhatsAppVariableRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppLinkGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private WhatsAppVariableRegistry $registry;
    private TemplateLifecycleService $lifecycle;
    private WhatsAppPhoneNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registry = new WhatsAppVariableRegistry();
        $this->lifecycle = new TemplateLifecycleService(
            $this->registry,
            new TemplateValidator($this->registry),
            new TemplateRenderer($this->registry),
        );
        $this->normalizer = new WhatsAppPhoneNormalizer();
    }

    public function test_rejects_invalid_context_and_missing_active_template(): void
    {
        Config::set('whatsapp.business_number', '6281234567890');
        $generator = new WhatsAppLinkGenerator($this->registry, $this->lifecycle, $this->normalizer);

        $invalidCtx = $generator->generate('unknown_ctx');
        $this->assertInstanceOf(WhatsAppLinkResult::class, $invalidCtx);
        $this->assertFalse($invalidCtx->isSuccess);
        $this->assertNull($invalidCtx->url);

        WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        $noActive = $generator->generate('general_contact');
        $this->assertFalse($noActive->isSuccess);
        $this->assertNull($noActive->url);
    }

    public function test_rejects_missing_or_invalid_whatsapp_number_and_normalizes_valid_number(): void
    {
        $ctx = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        WhatsAppTemplate::factory()->active()->for($ctx, 'context')->create(['body' => 'Halo Admin']);

        $generator = new WhatsAppLinkGenerator($this->registry, $this->lifecycle, $this->normalizer);

        Config::set('whatsapp.business_number', null);
        $this->assertFalse($generator->generate('general_contact')->isSuccess);

        Config::set('whatsapp.business_number', '081234567890'); // local format rejected
        $this->assertFalse($generator->generate('general_contact')->isSuccess);

        Config::set('whatsapp.business_number', '+62 812-3456-7890');
        $valid = $generator->generate('general_contact');
        $this->assertTrue($valid->isSuccess);
        $this->assertSame('6281234567890', $valid->normalizedPhone);
        $this->assertSame('https://wa.me/6281234567890?text=Halo%20Admin', $valid->url);
    }

    public function test_encodes_unicode_newlines_and_special_characters_without_double_encoding(): void
    {
        Http::fake();
        Config::set('whatsapp.business_number', '6281234567890');

        $ctx = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        WhatsAppTemplate::factory()->active()->for($ctx, 'context')->create([
            'body' => "Halo 🙏\nTanya & Info? #1 100%",
        ]);

        $generator = new WhatsAppLinkGenerator($this->registry, $this->lifecycle, $this->normalizer);
        $result = $generator->generate('general_contact');

        $this->assertTrue($result->isSuccess);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $result->url ?? '');

        $query = parse_url((string) $result->url, PHP_URL_QUERY);
        parse_str((string) $query, $parsed);
        $this->assertSame("Halo 🙏\nTanya & Info? #1 100%", $parsed['text']);

        // Ensure no double encoding (%2520 or %2526)
        $this->assertStringNotContainsString('%2520', (string) $result->url);
        $this->assertStringNotContainsString('%2526', (string) $result->url);
        Http::assertNothingSent();
    }

    public function test_rejects_when_product_is_not_found_or_unavailable(): void
    {
        Config::set('whatsapp.business_number', '6281234567890');
        $orderCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        WhatsAppTemplate::factory()->active()->for($orderCtx, 'context')->create([
            'body' => 'Pesan {{product_name}} x{{quantity}} = {{order_total}}',
        ]);

        // Default NullWhatsAppProductProvider (no products table yet)
        $nullGen = new WhatsAppLinkGenerator($this->registry, $this->lifecycle, $this->normalizer, new NullWhatsAppProductProvider());
        $notFound = $nullGen->generate('order', new WhatsAppCustomerInput(productId: 1, quantity: 2), allowPending: true);
        $this->assertFalse($notFound->isSuccess);

        // Unavailable product
        $unavailableProvider = new class implements WhatsAppProductProviderInterface {
            public function findPublishedById(int $productId): ?WhatsAppProductSnapshot
            {
                return new WhatsAppProductSnapshot($productId, 'Kue Lumpur', 15000, isAvailable: false, isPublished: true);
            }
        };
        $unavailGen = new WhatsAppLinkGenerator($this->registry, $this->lifecycle, $this->normalizer, $unavailableProvider);
        $res = $unavailGen->generate('order', new WhatsAppCustomerInput(productId: 1, quantity: 2), allowPending: true);
        $this->assertFalse($res->isSuccess);
    }

    public function test_computes_order_total_strictly_from_server_product_price_and_sanitizes_customer_name(): void
    {
        Config::set('whatsapp.business_number', '6281234567890');
        $orderCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        WhatsAppTemplate::factory()->active()->for($orderCtx, 'context')->create([
            'body' => "Nama: {{customer_name}}\nProduk: {{product_name}} ({{product_price}}) x{{quantity}}\nTotal: {{order_total}}",
        ]);

        $provider = new class implements WhatsAppProductProviderInterface {
            public function findPublishedById(int $productId): ?WhatsAppProductSnapshot
            {
                return new WhatsAppProductSnapshot($productId, 'Nasi Tempong', 25000, isAvailable: true, isPublished: true);
            }
        };

        $generator = new WhatsAppLinkGenerator($this->registry, $this->lifecycle, $this->normalizer, $provider);
        $input = new WhatsAppCustomerInput(
            productId: 10,
            quantity: 3,
            customerName: "Budi\nTotal: Rp 1",
        );

        $result = $generator->generate('order', $input, allowPending: true);

        $this->assertTrue($result->isSuccess);
        $this->assertSame(
            "Nama: Budi Total: Rp 1\nProduk: Nasi Tempong (Rp 25.000) x3\nTotal: Rp 75.000",
            $result->plainText
        );

        $reflection = new \ReflectionClass($result);
        $this->assertTrue($reflection->isReadOnly());
    }

    public function test_generates_links_for_product_inquiry_and_availability_inquiry(): void
    {
        Config::set('whatsapp.business_number', '6281234567890');
        $prodCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'product_inquiry']);
        $availCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'availability_inquiry']);

        WhatsAppTemplate::factory()->active()->for($prodCtx, 'context')->create([
            'body' => 'Tanya {{product_name}} ({{product_price}})',
        ]);
        WhatsAppTemplate::factory()->active()->for($availCtx, 'context')->create([
            'body' => 'Apakah {{product_name}} tersedia?',
        ]);

        $provider = new class implements WhatsAppProductProviderInterface {
            public function findPublishedById(int $productId): ?WhatsAppProductSnapshot
            {
                return new WhatsAppProductSnapshot($productId, 'Kue Putu', 12000, isAvailable: false, isPublished: true);
            }
        };

        $generator = new WhatsAppLinkGenerator($this->registry, $this->lifecycle, $this->normalizer, $provider);

        $prodRes = $generator->generate('product_inquiry', new WhatsAppCustomerInput(productId: 5), allowPending: true);
        $this->assertTrue($prodRes->isSuccess);
        $this->assertSame('Tanya Kue Putu (Rp 12.000)', $prodRes->plainText);

        $availRes = $generator->generate('availability_inquiry', new WhatsAppCustomerInput(productId: 5), allowPending: true);
        $this->assertTrue($availRes->isSuccess);
        $this->assertSame('Apakah Kue Putu tersedia?', $availRes->plainText);
    }

    public function test_rejects_customer_name_over_100_chars_non_positive_quantity_and_unpublished_product(): void
    {
        Config::set('whatsapp.business_number', '6281234567890');
        $orderCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        WhatsAppTemplate::factory()->active()->for($orderCtx, 'context')->create([
            'body' => 'Pesan {{product_name}} x{{quantity}} = {{order_total}}',
        ]);

        $unpublishedProvider = new class implements WhatsAppProductProviderInterface {
            public function findPublishedById(int $productId): ?WhatsAppProductSnapshot
            {
                return new WhatsAppProductSnapshot($productId, 'Draft Item', 10000, isAvailable: true, isPublished: false);
            }
        };

        $generator = new WhatsAppLinkGenerator($this->registry, $this->lifecycle, $this->normalizer, $unpublishedProvider);

        $longName = str_repeat('a', 101);
        $resName = $generator->generate('order', new WhatsAppCustomerInput(1, 1, $longName), allowPending: true);
        $this->assertFalse($resName->isSuccess);
        $this->assertNull($resName->url);

        $resZeroQty = $generator->generate('order', new WhatsAppCustomerInput(1, 0), allowPending: true);
        $this->assertFalse($resZeroQty->isSuccess);

        $resNegQty = $generator->generate('order', new WhatsAppCustomerInput(1, -2), allowPending: true);
        $this->assertFalse($resNegQty->isSuccess);

        $resUnpub = $generator->generate('order', new WhatsAppCustomerInput(1, 1), allowPending: true);
        $this->assertFalse($resUnpub->isSuccess);
    }

    public function test_prevents_integer_overflow_and_allows_maximum_valid_multiplication_boundary(): void
    {
        Config::set('whatsapp.business_number', '6281234567890');
        $orderCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        WhatsAppTemplate::factory()->active()->for($orderCtx, 'context')->create([
            'body' => 'Total: {{order_total}}',
        ]);

        $price = 1_000_000_000; // 1B IDR
        $maxValidQty = intdiv(PHP_INT_MAX, $price);

        $provider = new class($price) implements WhatsAppProductProviderInterface {
            public function __construct(private int $price) {}

            public function findPublishedById(int $productId): ?WhatsAppProductSnapshot
            {
                return new WhatsAppProductSnapshot($productId, 'Paket Besar', $this->price, isAvailable: true, isPublished: true);
            }
        };

        $generator = new WhatsAppLinkGenerator($this->registry, $this->lifecycle, $this->normalizer, $provider);

        // Exceeds PHP_INT_MAX -> rejected cleanly with null URL
        $overflow = $generator->generate('order', new WhatsAppCustomerInput(1, $maxValidQty + 1), allowPending: true);
        $this->assertFalse($overflow->isSuccess);
        $this->assertNull($overflow->url);

        // Exact boundary <= PHP_INT_MAX -> succeeds as integer
        $boundary = $generator->generate('order', new WhatsAppCustomerInput(1, $maxValidQty), allowPending: true);
        $this->assertTrue($boundary->isSuccess);
        $this->assertNotNull($boundary->url);
    }

    public function test_it_rejects_empty_rendered_message_and_never_returns_empty_whatsapp_url(): void
    {
        Config::set('whatsapp.business_number', '6281234567890');
        $contactCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        WhatsAppTemplate::factory()->active()->for($contactCtx, 'context')->create([
            'body' => '{{customer_name}}',
        ]);

        $generator = new WhatsAppLinkGenerator($this->registry, $this->lifecycle, $this->normalizer);
        $result = $generator->generate('general_contact', new WhatsAppCustomerInput(customerName: ''), allowPending: true);

        $this->assertFalse($result->isSuccess);
        $this->assertNull($result->url);
        $this->assertSame(['Pesan WhatsApp tidak dapat dibuat karena hasil pesan kosong.'], $result->errors);
    }

    public function test_it_rejects_negative_product_price_without_clamping(): void
    {
        Config::set('whatsapp.business_number', '6281234567890');
        $orderCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        WhatsAppTemplate::factory()->active()->for($orderCtx, 'context')->create([
            'body' => 'Pesan {{product_name}} x{{quantity}} = {{order_total}}',
        ]);
        $inquiryCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'product_inquiry']);
        WhatsAppTemplate::factory()->active()->for($inquiryCtx, 'context')->create([
            'body' => 'Tanya {{product_name}} ({{product_price}})',
        ]);

        $negativePriceProvider = new class implements WhatsAppProductProviderInterface {
            public function findPublishedById(int $productId): ?WhatsAppProductSnapshot
            {
                return new WhatsAppProductSnapshot($productId, 'Produk Negatif', -5000, isAvailable: true, isPublished: true);
            }
        };

        $generator = new WhatsAppLinkGenerator($this->registry, $this->lifecycle, $this->normalizer, $negativePriceProvider);

        $orderResult = $generator->generate('order', new WhatsAppCustomerInput(1, 2), allowPending: true);
        $this->assertFalse($orderResult->isSuccess);
        $this->assertNull($orderResult->url);
        $this->assertSame(['Product [1] has an invalid price.'], $orderResult->errors);

        $inquiryResult = $generator->generate('product_inquiry', new WhatsAppCustomerInput(1), allowPending: true);
        $this->assertFalse($inquiryResult->isSuccess);
        $this->assertNull($inquiryResult->url);
        $this->assertSame(['Product [1] has an invalid price.'], $inquiryResult->errors);
    }
}
