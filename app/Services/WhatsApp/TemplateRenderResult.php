<?php

namespace App\Services\WhatsApp;

/**
 * Immutable result returned by TemplateRenderer.
 */
final readonly class TemplateRenderResult
{
    /**
     * @param  list<string>  $errors
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public bool $isSuccess,
        public string $context,
        public ?string $renderedText = null,
        public array $errors = [],
        public array $metadata = [],
    ) {}
}
