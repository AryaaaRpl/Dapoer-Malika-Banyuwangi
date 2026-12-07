<?php

namespace App\Services\WhatsApp;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/**
 * Authoritative Eloquent-backed product provider for WhatsApp link generation.
 */
final class EloquentWhatsAppProductProvider implements WhatsAppProductProviderInterface
{
    public function findPublishedById(int $productId): ?WhatsAppProductSnapshot
    {
        $product = Product::query()
            ->whereNull('archived_at')
            ->whereNull('deleted_at')
            ->whereHas('category', static fn (Builder $query): Builder => $query->where('is_active', true))
            ->whereKey($productId)
            ->first();

        if ($product === null) {
            return null;
        }

        return new WhatsAppProductSnapshot(
            id: $product->id,
            name: $product->name,
            priceIdr: $product->price,
            isAvailable: $product->is_available,
            isPublished: $product->is_published,
        );
    }
}
