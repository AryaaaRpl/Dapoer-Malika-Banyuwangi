<?php

namespace App\Services\WhatsApp;

/**
 * Authoritative server-side product snapshot retrieved from database storage.
 */
final readonly class WhatsAppProductSnapshot
{
    public function __construct(
        public int $id,
        public string $name,
        public int $priceIdr,
        public bool $isAvailable,
        public bool $isPublished,
    ) {}
}
