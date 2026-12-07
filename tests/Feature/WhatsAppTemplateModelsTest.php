<?php

namespace Tests\Feature;

use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppTemplateModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_context_model_uses_expected_table_and_persists_attributes(): void
    {
        $context = WhatsAppTemplateContext::factory()->create([
            'context_key' => 'order',
            'name' => 'Order',
        ]);

        $this->assertSame('whatsapp_template_contexts', $context->getTable());
        $this->assertDatabaseHas('whatsapp_template_contexts', [
            'id' => $context->id,
            'context_key' => 'order',
            'name' => 'Order',
        ]);
    }

    public function test_context_has_many_templates_and_excludes_unrelated_templates(): void
    {
        $contextA = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        $contextB = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);

        $templateA1 = WhatsAppTemplate::factory()->for($contextA, 'context')->create();
        $templateA2 = WhatsAppTemplate::factory()->for($contextA, 'context')->create();
        $templateB1 = WhatsAppTemplate::factory()->for($contextB, 'context')->create();

        $loaded = WhatsAppTemplateContext::with('templates')->findOrFail($contextA->id);

        $this->assertCount(2, $loaded->templates);
        $this->assertTrue($loaded->templates->contains($templateA1));
        $this->assertTrue($loaded->templates->contains($templateA2));
        $this->assertFalse($loaded->templates->contains($templateB1));
    }

    public function test_template_model_uses_expected_table_and_belongs_to_context(): void
    {
        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'product_inquiry']);
        $template = WhatsAppTemplate::factory()->for($context, 'context')->create();

        $this->assertSame('whatsapp_templates', $template->getTable());
        $this->assertInstanceOf(WhatsAppTemplateContext::class, $template->context);
        $this->assertSame($context->id, $template->context->id);
        $this->assertFalse($template->is_active);
    }

    public function test_generated_active_context_id_is_not_mass_assignable(): void
    {
        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);

        $template = WhatsAppTemplate::create([
            'context_id' => $context->id,
            'name' => 'Mass Assign Check',
            'body' => 'Halo {business_name}',
            'is_active' => false,
            'active_context_id' => 99999,
        ]);

        $template->refresh();

        $this->assertFalse($template->isFillable('active_context_id'));
        $this->assertNull($template->active_context_id);
    }

    public function test_template_respects_context_foreign_key_constraint(): void
    {
        $this->expectException(QueryException::class);

        WhatsAppTemplate::create([
            'context_id' => 999999,
            'name' => 'Orphan Template',
            'body' => 'Invalid context',
            'is_active' => false,
        ]);
    }

    public function test_multiple_inactive_templates_and_one_active_template_per_context_are_allowed(): void
    {
        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);

        WhatsAppTemplate::factory()->count(2)->for($context, 'context')->create();
        $active = WhatsAppTemplate::factory()->active()->for($context, 'context')->create();

        $active->refresh();

        $this->assertTrue($active->is_active);
        $this->assertSame($context->id, $active->active_context_id);
        $this->assertSame(3, $context->templates()->count());
    }

    public function test_second_active_template_for_same_context_is_rejected_by_database(): void
    {
        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);

        WhatsAppTemplate::factory()->active()->for($context, 'context')->create();

        $this->expectException(QueryException::class);

        WhatsAppTemplate::factory()->active()->for($context, 'context')->create();
    }

    public function test_separate_contexts_can_each_have_one_active_template(): void
    {
        $contextA = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        $contextB = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);

        $activeA = WhatsAppTemplate::factory()->active()->for($contextA, 'context')->create();
        $activeB = WhatsAppTemplate::factory()->active()->for($contextB, 'context')->create();

        $activeA->refresh();
        $activeB->refresh();

        $this->assertSame($contextA->id, $activeA->active_context_id);
        $this->assertSame($contextB->id, $activeB->active_context_id);
    }

    public function test_deleting_referenced_context_is_rejected_by_on_delete_restrict(): void
    {
        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'availability_inquiry']);
        WhatsAppTemplate::factory()->for($context, 'context')->create();

        $this->expectException(QueryException::class);

        $context->delete();
    }
}
