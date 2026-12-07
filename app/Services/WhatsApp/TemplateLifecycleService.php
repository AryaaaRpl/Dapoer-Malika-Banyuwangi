<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Application-domain service managing active WhatsApp template selection and
 * atomic replacement per context (SRS FR-007, BR-002, REL-002, ADR-007).
 */
final class TemplateLifecycleService
{
    public function __construct(
        private readonly WhatsAppVariableRegistry $registry,
        private readonly TemplateValidator $validator,
        private readonly TemplateRenderer $renderer,
    ) {}

    public function getActive(string $contextKey): TemplateLifecycleResult
    {
        if (! $this->registry->hasContext($contextKey)) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: ["Unknown WhatsApp template context [{$contextKey}]."],
            );
        }

        $context = WhatsAppTemplateContext::query()
            ->where('context_key', $contextKey)
            ->first();

        if ($context === null) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: ["WhatsApp template context [{$contextKey}] is not provisioned in the database."],
            );
        }

        $active = $context->templates()
            ->where('is_active', true)
            ->first();

        if ($active === null) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: ["No active template found for context [{$contextKey}]."],
            );
        }

        return new TemplateLifecycleResult(
            isSuccess: true,
            context: $contextKey,
            template: $active,
        );
    }

    /**
     * @return Collection<int, WhatsAppTemplate>
     */
    public function listForContext(string $contextKey): Collection
    {
        if (! $this->registry->hasContext($contextKey)) {
            throw new InvalidArgumentException("Unknown WhatsApp template context [{$contextKey}].");
        }

        $context = WhatsAppTemplateContext::query()
            ->where('context_key', $contextKey)
            ->first();

        if ($context === null) {
            return new Collection();
        }

        return $context->templates()
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->get();
    }

    public function activate(
        string $contextKey,
        int $templateId,
        bool $allowPending = false,
        bool $allowConditional = false,
    ): TemplateLifecycleResult {
        if (! $this->registry->hasContext($contextKey)) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: ["Unknown WhatsApp template context [{$contextKey}]."],
            );
        }

        $context = WhatsAppTemplateContext::query()
            ->where('context_key', $contextKey)
            ->first();

        if ($context === null) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: ["WhatsApp template context [{$contextKey}] is not provisioned in the database."],
            );
        }

        $candidate = WhatsAppTemplate::query()->find($templateId);

        if ($candidate === null) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: ["Unknown WhatsApp template [{$templateId}]."],
            );
        }

        if ($candidate->context_id !== $context->id) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: ["Template [{$templateId}] does not belong to context [{$contextKey}]."],
            );
        }

        $validation = $this->validator->validate(
            context: $contextKey,
            body: $candidate->body,
            allowPending: $allowPending,
            allowConditional: $allowConditional,
        );

        if (! $validation->isValid) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: $validation->errors,
                metadata: ['validation_metadata' => $validation->metadata],
            );
        }

        try {
            /** @var array{activated: WhatsAppTemplate, previous: ?WhatsAppTemplate, already_active: bool} $outcome */
            $outcome = DB::transaction(function () use ($context, $templateId): array {
                // Lock permanent parent context row to serialize concurrent activations (MySQL InnoDB).
                WhatsAppTemplateContext::query()
                    ->whereKey($context->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $target = WhatsAppTemplate::query()
                    ->whereKey($templateId)
                    ->lockForUpdate()
                    ->first();

                if ($target === null || $target->context_id !== $context->id) {
                    throw new RuntimeException('Target template no longer exists or no longer belongs to context.');
                }

                $previous = WhatsAppTemplate::query()
                    ->where('context_id', $context->id)
                    ->where('is_active', true)
                    ->first();

                if ($previous !== null && $previous->id === $target->id) {
                    return [
                        'activated' => $target->fresh(),
                        'previous' => $previous,
                        'already_active' => true,
                    ];
                }

                // Deactivate before activating so uq_wa_templates_active_context is never transiently violated.
                WhatsAppTemplate::query()
                    ->where('context_id', $context->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);

                $target->is_active = true;
                $target->save();

                return [
                    'activated' => $target->fresh(),
                    'previous' => $previous,
                    'already_active' => false,
                ];
            });
        } catch (QueryException) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: ['Concurrent activation conflict or database integrity failure.'],
            );
        } catch (RuntimeException $e) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: [$e->getMessage()],
            );
        }

        return new TemplateLifecycleResult(
            isSuccess: true,
            context: $contextKey,
            template: $outcome['activated'],
            previousActiveTemplate: $outcome['previous'],
            metadata: [
                'already_active' => $outcome['already_active'],
                'validation_warnings' => $validation->warnings,
            ],
        );
    }

    /**
     * Direct deactivation of an active template is prohibited (SRS FR-007 / BR-002).
     */
    public function deactivate(string $contextKey, int $templateId): TemplateLifecycleResult
    {
        if (! $this->registry->hasContext($contextKey)) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: ["Unknown WhatsApp template context [{$contextKey}]."],
            );
        }

        return new TemplateLifecycleResult(
            isSuccess: false,
            context: $contextKey,
            errors: ['Direct deactivation of an active template is prohibited; activate another template to replace it.'],
            metadata: ['template_id' => $templateId],
        );
    }

    /**
     * Delete an inactive template inside a context-locked transaction; deleting the
     * active template is prohibited (SRS FR-007 / BR-002, AUD-P54-001).
     */
    public function delete(string $contextKey, int $templateId): TemplateLifecycleResult
    {
        if (! $this->registry->hasContext($contextKey)) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: ["Unknown WhatsApp template context [{$contextKey}]."],
            );
        }

        try {
            DB::transaction(function () use ($contextKey, $templateId): void {
                $context = WhatsAppTemplateContext::query()
                    ->where('context_key', $contextKey)
                    ->lockForUpdate()
                    ->first();

                if ($context === null) {
                    throw new RuntimeException("WhatsApp template context [{$contextKey}] is not provisioned in the database.");
                }

                $target = WhatsAppTemplate::query()
                    ->whereKey($templateId)
                    ->lockForUpdate()
                    ->first();

                if ($target === null) {
                    throw new RuntimeException("Unknown WhatsApp template [{$templateId}].");
                }

                if ($target->context_id !== $context->id) {
                    throw new RuntimeException("Template [{$templateId}] does not belong to context [{$contextKey}].");
                }

                if ($target->is_active) {
                    throw new RuntimeException("Cannot delete the active template for context [{$contextKey}]; activate another template first.");
                }

                $target->delete();
            });
        } catch (QueryException) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: ['Database integrity failure while deleting template.'],
            );
        } catch (RuntimeException $e) {
            return new TemplateLifecycleResult(
                isSuccess: false,
                context: $contextKey,
                errors: [$e->getMessage()],
            );
        }

        return new TemplateLifecycleResult(
            isSuccess: true,
            context: $contextKey,
            metadata: ['deleted_template_id' => $templateId],
        );
    }

    /**
     * Render a validated active template using TemplateRenderer without performing DB writes.
     *
     * @param  array<string, mixed>  $runtimeValues
     * @param  array<string, string>  $trustedSources
     */
    public function renderActive(
        string $contextKey,
        array $runtimeValues,
        array $trustedSources = [],
        bool $allowPending = false,
        bool $allowConditional = false,
    ): TemplateRenderResult {
        $activeResult = $this->getActive($contextKey);

        if (! $activeResult->isSuccess || $activeResult->template === null) {
            return new TemplateRenderResult(
                isSuccess: false,
                context: $contextKey,
                errors: $activeResult->errors,
            );
        }

        $validation = $this->validator->validate(
            context: $contextKey,
            body: $activeResult->template->body,
            allowPending: $allowPending,
            allowConditional: $allowConditional,
        );

        return $this->renderer->render(
            context: $contextKey,
            body: $activeResult->template->body,
            validation: $validation,
            runtimeValues: $runtimeValues,
            trustedSources: $trustedSources,
        );
    }
}
