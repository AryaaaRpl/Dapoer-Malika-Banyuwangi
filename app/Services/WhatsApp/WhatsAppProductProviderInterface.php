<?php

namespace App\Services\WhatsApp;

/**
 * Contract for resolving authoritative published product data from server storage.
 */
interface WhatsAppProductProviderInterface
{
    public function findPublishedById(int $productId): ?WhatsAppProductSnapshot;
}
