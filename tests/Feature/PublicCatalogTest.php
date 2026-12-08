<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_shows_only_publicly_visible_products_and_active_categories(): void
    {
        $this->withoutVite();

        $activeCategory = Category::factory()->create(['name' => 'Makanan Berat', 'slug' => 'makanan-berat', 'is_active' => true]);
        $inactiveCategory = Category::factory()->create(['name' => 'Kategori Nonaktif', 'slug' => 'nonaktif', 'is_active' => false]);

        $visible = Product::factory()->create([
            'category_id' => $activeCategory->id,
            'name' => 'Nasi Tempong Spesial',
            'slug' => 'nasi-tempong-spesial',
            'price' => 28000,
            'is_published' => true,
            'is_available' => true,
        ]);

        Product::factory()->create([
            'category_id' => $activeCategory->id,
            'name' => 'Produk Draft Rahasia',
            'slug' => 'produk-draft',
            'is_published' => false,
            'is_available' => true,
        ]);

        Product::factory()->create([
            'category_id' => $activeCategory->id,
            'name' => 'Produk Habis',
            'slug' => 'produk-habis',
            'is_published' => true,
            'is_available' => false,
        ]);

        Product::factory()->create([
            'category_id' => $activeCategory->id,
            'name' => 'Produk Diarsipkan',
            'slug' => 'produk-arsip',
            'is_published' => true,
            'is_available' => true,
            'archived_at' => now(),
        ]);

        $softDeleted = Product::factory()->create([
            'category_id' => $activeCategory->id,
            'name' => 'Produk Dihapus',
            'slug' => 'produk-dihapus',
            'is_published' => true,
            'is_available' => true,
        ]);
        $softDeleted->delete();

        Product::factory()->create([
            'category_id' => $inactiveCategory->id,
            'name' => 'Produk Kategori Nonaktif',
            'slug' => 'produk-kat-nonaktif',
            'is_published' => true,
            'is_available' => true,
        ]);

        $response = $this->get(route('catalog.index'));

        $response->assertOk();
        $response->assertSee($visible->name);
        $response->assertSee('Rp 28.000');
        $response->assertSee('Makanan Berat');
        $response->assertDontSee('Kategori Nonaktif');
        $response->assertDontSee('Produk Draft Rahasia');
        $response->assertDontSee('Produk Habis');
        $response->assertDontSee('Produk Diarsipkan');
        $response->assertDontSee('Produk Dihapus');
        $response->assertDontSee('Produk Kategori Nonaktif');
    }

    public function test_catalog_supports_category_filtering_search_and_pagination(): void
    {
        $this->withoutVite();

        $catFood = Category::factory()->create(['name' => 'Lauk Pauk', 'slug' => 'lauk-pauk', 'is_active' => true]);
        $catDrink = Category::factory()->create(['name' => 'Minuman', 'slug' => 'minuman', 'is_active' => true]);

        Product::factory()->create([
            'category_id' => $catFood->id,
            'name' => 'Ayam Betutu Banyuwangi',
            'slug' => 'ayam-betutu',
            'description' => 'Ayam kampung bumbu rempah khas.',
            'is_published' => true,
            'is_available' => true,
        ]);

        Product::factory()->create([
            'category_id' => $catDrink->id,
            'name' => 'Es Temulawak Segar',
            'slug' => 'es-temulawak',
            'description' => 'Minuman herbal tradisional.',
            'is_published' => true,
            'is_available' => true,
        ]);

        // Category filter
        $catResponse = $this->get(route('catalog.index', ['category' => 'minuman']));
        $catResponse->assertOk();
        $catResponse->assertSee('Es Temulawak Segar');
        $catResponse->assertDontSee('Ayam Betutu Banyuwangi');

        // Search filter
        $searchResponse = $this->get(route('catalog.index', ['q' => 'rempah']));
        $searchResponse->assertOk();
        $searchResponse->assertSee('Ayam Betutu Banyuwangi');
        $searchResponse->assertDontSee('Es Temulawak Segar');

        // Pagination (> 12 products)
        Product::factory()->count(13)->create([
            'category_id' => $catFood->id,
            'is_published' => true,
            'is_available' => true,
        ]);

        $page2Response = $this->get(route('catalog.index', ['page' => 2]));
        $page2Response->assertOk();
        $page2Response->assertSee('?page=1', false);
    }

    public function test_product_detail_renders_gallery_schema_and_enforces_visibility_rules(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', '6281234567890');

        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'availability_inquiry']);
        WhatsAppTemplate::factory()->active()->for($context, 'context')->create([
            'body' => 'Halo {{business_name}}, apakah {{product_name}} ({{product_price}}) masih tersedia?',
        ]);

        $category = Category::factory()->create(['name' => 'Sambal', 'slug' => 'sambal', 'is_active' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Sambal Tempong Botol',
            'slug' => 'sambal-tempong-botol',
            'price' => 25000,
            'description' => 'Sambal segar pedas khas Banyuwangi.',
            'is_published' => true,
            'is_available' => true,
        ]);

        ProductImage::factory()->primary()->create([
            'product_id' => $product->id,
            'path' => 'products/1/sambal-1.webp',
            'alt_text' => 'Foto Sambal Utama',
            'sort_order' => 0,
        ]);
        ProductImage::factory()->create([
            'product_id' => $product->id,
            'path' => 'products/1/sambal-2.webp',
            'alt_text' => 'Foto Sambal Kedua',
            'sort_order' => 1,
        ]);

        $response = $this->get(route('products.show', $product->slug));

        $response->assertOk();
        $response->assertSee('Sambal Tempong Botol');
        $response->assertSee('Rp 25.000');
        $response->assertSee('/storage/products/1/sambal-1.webp', false);
        $response->assertSee('/storage/products/1/sambal-2.webp', false);
        $response->assertSee('"@type":"Product"', false);
        $response->assertSee('https://wa.me/6281234567890?text=', false);

        // Hidden products must return 404
        $draft = Product::factory()->create(['category_id' => $category->id, 'slug' => 'draft-item', 'is_published' => false, 'is_available' => true]);
        $unavailable = Product::factory()->create(['category_id' => $category->id, 'slug' => 'unavail-item', 'is_published' => true, 'is_available' => false]);
        $archived = Product::factory()->create(['category_id' => $category->id, 'slug' => 'arch-item', 'is_published' => true, 'is_available' => true, 'archived_at' => now()]);

        $this->get(route('products.show', $draft->slug))->assertNotFound();
        $this->get(route('products.show', $unavailable->slug))->assertNotFound();
        $this->get(route('products.show', $archived->slug))->assertNotFound();
    }

    public function test_home_featured_products_and_sitemap_link_to_public_catalog(): void
    {
        $this->withoutVite();

        $category = Category::factory()->create(['is_active' => true]);
        $featured = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Rujak Soto Khas',
            'slug' => 'rujak-soto-khas',
            'is_published' => true,
            'is_available' => true,
            'is_featured' => true,
        ]);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('Rujak Soto Khas');
        $homeResponse->assertSee(route('products.show', $featured->slug), false);

        $sitemapResponse = $this->get(route('sitemap'));
        $sitemapResponse->assertOk();
        $sitemapResponse->assertSee(route('catalog.index'), false);
        $sitemapResponse->assertSee(route('products.show', $featured->slug), false);
    }

    public function test_product_detail_json_ld_escapes_hostile_script_breakout_and_remains_parseable(): void
    {
        $this->withoutVite();

        $category = Category::factory()->create(['is_active' => true]);
        $hostileProductName = 'Ayam </script><script>alert("xss")</script> & \'Rempah\'';
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => $hostileProductName,
            'slug' => 'ayam-rempah-safe',
            'description' => 'Deskripsi </script><img src=x onerror=alert(1)> lezat.',
            'price' => 45000,
            'is_published' => true,
            'is_available' => true,
        ]);

        $response = $this->get(route('products.show', $product->slug));

        $response->assertOk();
        $response->assertDontSee('</script><script>alert("xss")</script>', false);

        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);

        $decoded = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Product', $decoded['@type']);
        $this->assertSame($hostileProductName, $decoded['name']);
        $this->assertSame(45000, $decoded['offers']['price']);
    }

    public function test_product_detail_prefers_product_inquiry_and_falls_back_to_availability_inquiry_and_hides_when_unconfigured(): void
    {
        $this->withoutVite();
        Config::set('whatsapp.business_number', null);

        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Ayam Kesrut',
            'slug' => 'ayam-kesrut',
            'price' => 32000,
            'is_published' => true,
            'is_available' => true,
        ]);

        $availabilityCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'availability_inquiry']);
        $productCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'product_inquiry']);

        WhatsAppTemplate::factory()->active()->for($availabilityCtx, 'context')->create([
            'body' => 'Cek stok {{product_name}} ({{product_price}})',
        ]);
        WhatsAppTemplate::factory()->active()->for($productCtx, 'context')->create([
            'body' => 'Tanya menu {{product_name}} ({{product_price}})',
        ]);

        // Unconfigured WhatsApp number hides wa.me link cleanly
        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertDontSee('https://wa.me/', false);

        // Configured number prefers product_inquiry when both are active
        Config::set('whatsapp.business_number', '6281234567890');
        $expectedProductUrl = 'https://wa.me/6281234567890?text=' . rawurlencode('Tanya menu Ayam Kesrut (Rp 32.000)');
        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee($expectedProductUrl, false);

        // Falls back to availability_inquiry if product_inquiry has no active template
        $productCtx->templates()->delete();
        $expectedAvailabilityUrl = 'https://wa.me/6281234567890?text=' . rawurlencode('Cek stok Ayam Kesrut (Rp 32.000)');
        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee($expectedAvailabilityUrl, false);
    }
}
