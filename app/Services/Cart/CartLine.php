<?php

namespace App\Services\Cart;

final readonly class CartLine
{
    public function __construct(
        public int $productId,
        public string $name,
        public ?string $slug,
        public ?string $categoryName,
        public int $unitPriceIdr,
        public int $quantity,
        public int $lineTotalIdr,
        public ?string $imageUrl,
        public string $imageAlt,
        public bool $isEligible,
        public ?string $ineligibleReason = null,
    ) {}

    public function unitPriceFormatted(): string
    {
        return 'Rp ' . number_format($this->unitPriceIdr, 0, ',', '.');
    }

    public function lineTotalFormatted(): string
    {
        return 'Rp ' . number_format($this->lineTotalIdr, 0, ',', '.');
    }
}
