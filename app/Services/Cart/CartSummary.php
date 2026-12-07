<?php

namespace App\Services\Cart;

final readonly class CartSummary
{
    /**
     * @param  list<CartLine>  $items
     * @param  list<CartLine>  $eligibleItems
     * @param  list<CartLine>  $staleItems
     */
    public function __construct(
        public array $items,
        public array $eligibleItems,
        public array $staleItems,
        public int $totalQuantity,
        public int $subtotalIdr,
    ) {}

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function hasStaleItems(): bool
    {
        return $this->staleItems !== [];
    }

    public function canCheckout(): bool
    {
        return $this->eligibleItems !== [] && ! $this->hasStaleItems();
    }

    public function subtotalFormatted(): string
    {
        return 'Rp ' . number_format($this->subtotalIdr, 0, ',', '.');
    }
}
