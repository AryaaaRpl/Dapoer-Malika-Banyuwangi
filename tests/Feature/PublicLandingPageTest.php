<?php

namespace Tests\Feature;

use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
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
}
