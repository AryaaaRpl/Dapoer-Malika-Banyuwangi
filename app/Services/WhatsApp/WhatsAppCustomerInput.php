<?php

namespace App\Services\WhatsApp;

/**
 * Immutable DTO representing ONLY customer-supplied inputs permitted from the browser.
 * Financial values (prices, totals) and target phone numbers are intentionally excluded.
 */
final readonly class WhatsAppCustomerInput
{
    public function __construct(
        public ?int $productId = null,
        public ?int $quantity = null,
        public ?string $customerName = null,
    ) {}
}
