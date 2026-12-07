<?php

namespace Tests\Unit;

use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateContext;
use App\Services\WhatsApp\TemplateLifecycleResult;
use App\Services\WhatsApp\TemplateLifecycleService;
use App\Services\WhatsApp\TemplateRenderer;
use App\Services\WhatsApp\TemplateValidator;
use App\Services\WhatsApp\WhatsAppVariableRegistry;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TemplateLifecycleServiceTest extends TestCase
{
    use RefreshDatabase;

    private TemplateLifecycleService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $registry = new WhatsAppVariableRegistry();
        $validator = new TemplateValidator($registry);
        $renderer = new TemplateRenderer($registry);
        $this->service = new TemplateLifecycleService($registry, $validator, $renderer);
    }

    public function test_retrieves_active_template_and_handles_missing_active_template(): void
    {
        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        WhatsAppTemplate::factory()->for($context, 'context')->create(['body' => 'Halo admin']);

        $missing = $this->service->getActive('general_contact');
        $this->assertInstanceOf(TemplateLifecycleResult::class, $missing);
        $this->assertFalse($missing->isSuccess);
        $this->assertNull($missing->template);

        $active = WhatsAppTemplate::factory()->active()->for($context, 'context')->create(['body' => 'Halo aktif']);
        $found = $this->service->getActive('general_contact');
        $this->assertTrue($found->isSuccess);
        $this->assertSame($active->id, $found->template?->id);
    }

    public function test_activates_and_atomically_replaces_active_template(): void
    {
        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        $first = WhatsAppTemplate::factory()->active()->for($context, 'context')->create(['body' => 'Pesan 1']);
        $second = WhatsAppTemplate::factory()->for($context, 'context')->create(['body' => 'Pesan 2']);

        $result = $this->service->activate('general_contact', $second->id);

        $this->assertTrue($result->isSuccess);
        $this->assertSame($second->id, $result->template?->id);
        $this->assertSame($first->id, $result->previousActiveTemplate?->id);

        $first->refresh();
        $second->refresh();
        $this->assertFalse($first->is_active);
        $this->assertNull($first->active_context_id);
        $this->assertTrue($second->is_active);
        $this->assertSame($context->id, $second->active_context_id);
    }

    public function test_rejects_invalid_pending_conditional_and_wrong_context_templates(): void
    {
        $orderCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);
        $generalCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);

        $activeGeneral = WhatsAppTemplate::factory()->active()->for($generalCtx, 'context')->create(['body' => 'Plain']);
        $invalid = WhatsAppTemplate::factory()->for($generalCtx, 'context')->create(['body' => 'Halo {{unknown}}']);
        $pending = WhatsAppTemplate::factory()->for($generalCtx, 'context')->create(['body' => 'Halo {{business_name}}']);
        $conditional = WhatsAppTemplate::factory()->for($orderCtx, 'context')->create(['body' => 'Items {{order_items}}']);

        $this->assertFalse($this->service->activate('unknown_ctx', $activeGeneral->id)->isSuccess);
        $this->assertFalse($this->service->activate('general_contact', 999999)->isSuccess);
        $this->assertFalse($this->service->activate('order', $activeGeneral->id)->isSuccess);
        $this->assertFalse($this->service->activate('general_contact', $invalid->id)->isSuccess);
        $this->assertFalse($this->service->activate('general_contact', $pending->id)->isSuccess);
        $this->assertFalse($this->service->activate('order', $conditional->id, allowPending: true)->isSuccess);

        $activeGeneral->refresh();
        $this->assertTrue($activeGeneral->is_active);
    }

    public function test_prohibits_direct_deactivation_and_deletion_of_active_template(): void
    {
        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        $active = WhatsAppTemplate::factory()->active()->for($context, 'context')->create(['body' => 'Plain']);
        $inactive = WhatsAppTemplate::factory()->for($context, 'context')->create(['body' => 'Draft']);

        $this->assertFalse($this->service->deactivate('general_contact', $active->id)->isSuccess);
        $this->assertFalse($this->service->delete('general_contact', $active->id)->isSuccess);
        $this->assertTrue($this->service->delete('general_contact', $inactive->id)->isSuccess);

        $this->assertDatabaseHas('whatsapp_templates', ['id' => $active->id, 'is_active' => 1]);
        $this->assertDatabaseMissing('whatsapp_templates', ['id' => $inactive->id]);
    }

    public function test_rolls_back_replacement_if_database_error_occurs(): void
    {
        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        $first = WhatsAppTemplate::factory()->active()->for($context, 'context')->create(['body' => 'Pesan 1']);
        $second = WhatsAppTemplate::factory()->for($context, 'context')->create(['body' => 'Pesan 2']);

        $rolledBack = false;
        try {
            DB::transaction(function () use ($context, $second): void {
                WhatsAppTemplate::query()->where('context_id', $context->id)->update(['is_active' => false]);
                $second->is_active = true;
                $second->save();
                throw new \RuntimeException('Simulated failure');
            });
        } catch (\RuntimeException) {
            $rolledBack = true;
        }

        $this->assertTrue($rolledBack);
        $first->refresh();
        $second->refresh();
        $this->assertTrue($first->is_active);
        $this->assertFalse($second->is_active);
    }

    public function test_database_unique_constraint_rejects_second_active_template(): void
    {
        $context = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        WhatsAppTemplate::factory()->active()->for($context, 'context')->create(['body' => 'Pesan 1']);

        $this->expectException(QueryException::class);
        WhatsAppTemplate::factory()->active()->for($context, 'context')->create(['body' => 'Pesan 2']);
    }

    public function test_delete_handles_missing_template_context_mismatch_rollback_and_repeated_lifecycle(): void
    {
        $generalCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'general_contact']);
        $orderCtx = WhatsAppTemplateContext::factory()->create(['context_key' => 'order']);

        $t1 = WhatsAppTemplate::factory()->active()->for($generalCtx, 'context')->create(['body' => 'Pesan 1']);
        $t2 = WhatsAppTemplate::factory()->for($generalCtx, 'context')->create(['body' => 'Pesan 2']);
        $tOrder = WhatsAppTemplate::factory()->for($orderCtx, 'context')->create(['body' => 'Order 1']);

        // Missing & mismatch
        $this->assertFalse($this->service->delete('general_contact', 999999)->isSuccess);
        $this->assertFalse($this->service->delete('general_contact', $tOrder->id)->isSuccess);

        // Repeated lifecycle: activate t2 -> delete t1 -> create t3 -> activate t3 -> delete t2
        $this->assertTrue($this->service->activate('general_contact', $t2->id)->isSuccess);
        $this->assertTrue($this->service->delete('general_contact', $t1->id)->isSuccess);

        $t3 = WhatsAppTemplate::factory()->for($generalCtx, 'context')->create(['body' => 'Pesan 3']);
        $this->assertTrue($this->service->activate('general_contact', $t3->id)->isSuccess);
        $this->assertTrue($this->service->delete('general_contact', $t2->id)->isSuccess);
        $this->assertFalse($this->service->delete('general_contact', $t3->id)->isSuccess);

        // Rollback on delete failure
        WhatsAppTemplate::deleting(static function (): bool {
            throw new \RuntimeException('Simulated delete failure');
        });
        $inactive = WhatsAppTemplate::factory()->for($generalCtx, 'context')->create(['body' => 'Pesan 4']);
        $failedDelete = $this->service->delete('general_contact', $inactive->id);
        $this->assertFalse($failedDelete->isSuccess);
        $this->assertDatabaseHas('whatsapp_templates', ['id' => $inactive->id]);
    }
}
