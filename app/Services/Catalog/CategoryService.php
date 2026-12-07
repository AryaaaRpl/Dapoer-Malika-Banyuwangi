<?php

namespace App\Services\Catalog;

use App\Models\Category;
use DomainException;

class CategoryService
{
    /**
     * @param  array{name: string, slug: string, description?: ?string, sort_order?: int, is_active?: bool}  $data
     */
    public function create(array $data): Category
    {
        return Category::create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    /**
     * @param  array{name: string, slug: string, description?: ?string, sort_order?: int, is_active?: bool}  $data
     */
    public function update(Category $category, array $data): Category
    {
        $category->update([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => (bool) ($data['is_active'] ?? $category->is_active),
        ]);

        return $category->refresh();
    }

    /**
     * Toggle category active status without mutating any assigned product lifecycle fields.
     */
    public function toggleActive(Category $category): Category
    {
        $category->is_active = ! $category->is_active;
        $category->save();

        return $category;
    }

    /**
     * Delete a category only if no products (including soft-deleted) reference it.
     */
    public function delete(Category $category): void
    {
        if ($category->products()->withTrashed()->exists()) {
            throw new DomainException('Kategori tidak dapat dihapus karena masih digunakan oleh produk.');
        }

        $category->delete();
    }
}
