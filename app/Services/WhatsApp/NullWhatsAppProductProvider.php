<?php

namespace App\Services\WhatsApp;

/**
 * Default product provider while the `products` table remains blocked by pending
 * business decisions (OQ-002, OQ-003, OQ-004, OQ-014). Never fabricates dummy data.
 */
final class NullWhatsAppProductProvider implements WhatsAppProductProviderInterface
{
    public function findPublishedById(int $productId): ?WhatsAppProductSnapshot
    {
        return null;
    }
}
