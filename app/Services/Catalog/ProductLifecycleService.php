<?php

namespace App\Services\Catalog;

use App\Models\Product;
use DomainException;
use Illuminate\Support\Facades\DB;

class ProductLifecycleService
{
    /**
     * Create a new product in Draft state (`is_published = false`).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product
    {
        return Product::create([
            'category_id' => (int) $data['category_id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'],
            'price' => (int) $data['price'],
            'is_available' => (bool) ($data['is_available'] ?? true),
            'is_published' => false,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'archived_at' => null,
        ]);
    }

    /**
     * Update editable product attributes without mutating lifecycle timestamps.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product
    {
        $product->update([
            'category_id' => (int) $data['category_id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'],
            'price' => (int) $data['price'],
            'is_available' => (bool) ($data['is_available'] ?? false),
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
        ]);

        return $product->refresh();
    }

    public function publish(Product $product): Product
    {
        return DB::transaction(function () use ($product): Product {
            $locked = Product::withTrashed()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            if ($locked->trashed() || $locked->archived_at !== null) {
                throw new DomainException('Produk yang diarsipkan atau berada di tempat sampah tidak dapat langsung ditayangkan.');
            }

            if (! $locked->images()->exists()) {
                throw new DomainException('Produk wajib memiliki minimal satu gambar sebelum ditayangkan.');
            }

            $locked->is_published = true;
            $locked->save();

            return $locked->refresh();
        });
    }

    public function unpublish(Product $product): Product
    {
        return DB::transaction(function () use ($product): Product {
            $locked = Product::withTrashed()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            if ($locked->trashed() || $locked->archived_at !== null) {
                throw new DomainException('Produk yang diarsipkan atau berada di tempat sampah tidak dapat diubah ke draf melalui aksi ini.');
            }

            $locked->is_published = false;
            $locked->save();

            return $locked->refresh();
        });
    }

    public function archive(Product $product): Product
    {
        return DB::transaction(function () use ($product): Product {
            $locked = Product::withTrashed()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            if ($locked->trashed()) {
                throw new DomainException('Produk di tempat sampah tidak dapat diarsipkan sebelum dipulihkan.');
            }

            $locked->archived_at = now();
            $locked->save();

            return $locked->refresh();
        });
    }

    /**
     * Unarchive always returns the product to Draft (`is_published = false`).
     */
    public function unarchive(Product $product): Product
    {
        return DB::transaction(function () use ($product): Product {
            $locked = Product::withTrashed()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            if ($locked->trashed() || $locked->archived_at === null) {
                throw new DomainException('Produk tidak berada dalam status diarsipkan.');
            }

            $locked->archived_at = null;
            $locked->is_published = false;
            $locked->save();

            return $locked->refresh();
        });
    }

    public function softDelete(Product $product): Product
    {
        if ($product->trashed()) {
            throw new DomainException('Produk sudah berada di tempat sampah.');
        }

        return DB::transaction(function () use ($product): Product {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $locked->archived_at = null;
            $locked->is_published = false;
            $locked->save();
            $locked->delete();

            return $locked;
        });
    }

    /**
     * Restore always returns the product to Draft (`is_published = false`) after
     * verifying `active_slug` uniqueness without stealing an active slug.
     */
    public function restore(Product $product): Product
    {
        if (! $product->trashed()) {
            throw new DomainException('Produk tidak berada di tempat sampah.');
        }

        return DB::transaction(function () use ($product): Product {
            $locked = Product::withTrashed()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            $collisionExists = Product::query()
                ->where('active_slug', $locked->slug)
                ->whereKeyNot($locked->id)
                ->exists();

            if ($collisionExists) {
                throw new DomainException(
                    "Slug \"{$locked->slug}\" sudah digunakan oleh produk lain. Ubah slug terlebih dahulu sebelum memulihkan produk.",
                );
            }

            $locked->archived_at = null;
            $locked->is_published = false;
            $locked->restore();

            return $locked->refresh();
        });
    }
}
