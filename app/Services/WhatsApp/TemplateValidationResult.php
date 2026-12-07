<?php

namespace App\Services\WhatsApp;

/**
 * Immutable result returned by TemplateValidator.
 */
final readonly class TemplateValidationResult
{
    /**
     * @param  list<string>  $placeholders
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public bool $isValid,
        public string $context,
        public array $placeholders = [],
        public array $errors = [],
        public array $warnings = [],
        public array $metadata = [],
    ) {}
}
