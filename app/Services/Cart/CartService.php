<?php

namespace App\Services\Cart;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;

/**
 * Session-based shopping cart service (ADR-009).
 *
 * Stores only `product_id => quantity` in HTTP session. All prices, availability,
 * and totals are derived strictly from the database on every read and checkout.
 */
final class CartService
{
    private const SESSION_KEY = 'dapoer_cart.items';

    public function __construct(
        private readonly Session $session,
    ) {}

    public function addItem(int $productId, int $quantity = 1): CartMutationResult
    {
        if ($quantity < 1) {
            return new CartMutationResult(
                isSuccess: false,
                message: 'Jumlah produk minimal adalah 1.',
            );
        }

        $product = Product::query()
            ->publiclyVisible()
            ->whereKey($productId)
            ->first();

        if ($product === null || $product->price < 0) {
            return new CartMutationResult(
                isSuccess: false,
                message: 'Produk tidak ditemukan atau sedang tidak tersedia untuk dipesan.',
            );
        }

        $items = $this->rawItems();
        $existingQty = $items[$productId] ?? 0;

        if ($quantity > PHP_INT_MAX - $existingQty || ($product->price > 0 && ($existingQty + $quantity) > intdiv(PHP_INT_MAX, $product->price))) {
            return new CartMutationResult(
                isSuccess: false,
                message: 'Jumlah pesanan melebihi batas perhitungan sistem.',
            );
        }

        $items[$productId] = $existingQty + $quantity;
        $this->putRawItems($items);

        return new CartMutationResult(
            isSuccess: true,
            message: "{$product->name} ditambahkan ke keranjang.",
        );
    }

    public function updateQuantity(int $productId, int $quantity): CartMutationResult
    {
        $items = $this->rawItems();

        if (! array_key_exists($productId, $items)) {
            return new CartMutationResult(
                isSuccess: false,
                message: 'Produk tidak ada di dalam keranjang.',
            );
        }

        if ($quantity <= 0) {
            unset($items[$productId]);
            $this->putRawItems($items);

            return new CartMutationResult(
                isSuccess: true,
                message: 'Produk dihapus dari keranjang.',
            );
        }

        $product = Product::query()
            ->publiclyVisible()
            ->whereKey($productId)
            ->first();

        if ($product === null || $product->price < 0) {
            return new CartMutationResult(
                isSuccess: false,
                message: 'Produk tidak lagi tersedia. Silakan hapus item dari keranjang.',
            );
        }

        if ($product->price > 0 && $quantity > intdiv(PHP_INT_MAX, $product->price)) {
            return new CartMutationResult(
                isSuccess: false,
                message: 'Jumlah pesanan melebihi batas perhitungan sistem.',
            );
        }

        $items[$productId] = $quantity;
        $this->putRawItems($items);

        return new CartMutationResult(
            isSuccess: true,
            message: "Jumlah {$product->name} diperbarui.",
        );
    }

    public function removeItem(int $productId): void
    {
        $items = $this->rawItems();

        if (array_key_exists($productId, $items)) {
            unset($items[$productId]);
            $this->putRawItems($items);
        }
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    public function countItems(): int
    {
        $items = $this->rawItems();

        return $items === [] ? 0 : array_sum($items);
    }

    public function summary(): CartSummary
    {
        $rawItems = $this->rawItems();

        if ($rawItems === []) {
            return new CartSummary(
                items: [],
                eligibleItems: [],
                staleItems: [],
                totalQuantity: 0,
                subtotalIdr: 0,
            );
        }

        $products = Product::withTrashed()
            ->with(['category', 'primaryImage', 'images'])
            ->whereIn('id', array_keys($rawItems))
            ->get()
            ->keyBy('id');

        $items = [];
        $eligibleItems = [];
        $staleItems = [];
        $totalQuantity = 0;
        $subtotalIdr = 0;

        foreach ($rawItems as $productId => $quantity) {
            /** @var Product|null $product */
            $product = $products->get($productId);

            if ($product === null) {
                $line = new CartLine(
                    productId: $productId,
                    name: 'Produk sudah tidak tersedia',
                    slug: null,
                    categoryName: null,
                    unitPriceIdr: 0,
                    quantity: $quantity,
                    lineTotalIdr: 0,
                    imageUrl: null,
                    imageAlt: 'Produk tidak tersedia',
                    isEligible: false,
                    ineligibleReason: 'Produk ini telah dihapus dari katalog.',
                );
                $items[] = $line;
                $staleItems[] = $line;
                continue;
            }

            $isEligible = $product->isPubliclyVisible()
                && $quantity <= intdiv(PHP_INT_MAX, max(1, $product->price));

            $lineTotalIdr = $isEligible ? ($product->price * $quantity) : 0;

            if ($isEligible && $lineTotalIdr > PHP_INT_MAX - $subtotalIdr) {
                $isEligible = false;
                $lineTotalIdr = 0;
                $ineligibleReason = 'Total harga melebihi batas perhitungan sistem.';
            } else {
                $ineligibleReason = $isEligible ? null : $this->resolveIneligibleReason($product);
            }

            $image = $product->primaryImage ?? $product->images->first();
            $line = new CartLine(
                productId: $product->id,
                name: $product->name,
                slug: $isEligible ? $product->slug : null,
                categoryName: $product->category?->name,
                unitPriceIdr: $product->price,
                quantity: $quantity,
                lineTotalIdr: $lineTotalIdr,
                imageUrl: $product->resolvePrimaryImageUrl(),
                imageAlt: $image?->alt_text ?? $product->name,
                isEligible: $isEligible,
                ineligibleReason: $ineligibleReason,
            );

            $items[] = $line;

            if ($isEligible) {
                $eligibleItems[] = $line;
                $totalQuantity += $quantity;
                $subtotalIdr += $lineTotalIdr;
            } else {
                $staleItems[] = $line;
            }
        }

        return new CartSummary(
            items: $items,
            eligibleItems: $eligibleItems,
            staleItems: $staleItems,
            totalQuantity: $totalQuantity,
            subtotalIdr: $subtotalIdr,
        );
    }

    /**
     * @return array<int, int>
     */
    private function rawItems(): array
    {
        $stored = $this->session->get(self::SESSION_KEY, []);
        if (! is_array($stored)) {
            return [];
        }

        $normalized = [];
        foreach ($stored as $productId => $quantity) {
            if (is_numeric($productId) && is_int($quantity) && (int) $productId > 0 && $quantity > 0) {
                $normalized[(int) $productId] = $quantity;
            }
        }

        return $normalized;
    }

    /**
     * @param  array<int, int>  $items
     */
    private function putRawItems(array $items): void
    {
        if ($items === []) {
            $this->session->forget(self::SESSION_KEY);
            return;
        }

        $this->session->put(self::SESSION_KEY, $items);
    }

    private function resolveIneligibleReason(Product $product): string
    {
        if ($product->deleted_at !== null || $product->archived_at !== null || ! $product->is_published) {
            return 'Produk ini tidak lagi dipublikasikan di katalog.';
        }

        if ($product->category?->is_active !== true) {
            return 'Kategori produk ini sedang nonaktif.';
        }

        if (! $product->is_available) {
            return 'Stok produk ini sedang habis atau tidak tersedia.';
        }

        return 'Produk ini tidak memenuhi syarat pemesanan saat ini.';
    }
}
