<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppTemplate;

/**
 * Immutable result returned by TemplateLifecycleService operations.
 */
final readonly class TemplateLifecycleResult
{
    /**
     * @param  list<string>  $errors
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public bool $isSuccess,
        public string $context,
        public ?WhatsAppTemplate $template = null,
        public ?WhatsAppTemplate $previousActiveTemplate = null,
        public array $errors = [],
        public array $metadata = [],
    ) {}
}
