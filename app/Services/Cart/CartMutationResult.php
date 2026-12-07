<?php

namespace App\Services\Cart;

final readonly class CartMutationResult
{
    public function __construct(
        public bool $isSuccess,
        public string $message,
    ) {}
}
