<?php

namespace App\Services\WhatsApp;

/**
 * Immutable result returned by WhatsAppLinkGenerator.
 */
final readonly class WhatsAppLinkResult
{
    /**
     * @param  list<string>  $errors
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public bool $isSuccess,
        public string $context,
        public ?string $url = null,
        public ?string $plainText = null,
        public ?string $normalizedPhone = null,
        public array $errors = [],
        public array $metadata = [],
    ) {}
}
