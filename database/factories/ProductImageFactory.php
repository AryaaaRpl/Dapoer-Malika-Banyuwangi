<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImage>
 */
class ProductImageFactory extends Factory
{
    protected $model = ProductImage::class;

    /**
     * Default to non-primary so multiple factory images can be attached to a single product
     * without violating `uq_product_images_primary`.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'disk' => 'public',
            'path' => 'products/synthetic-' . fake()->unique()->numberBetween(1000, 999999) . '.webp',
            'alt_text' => 'Foto ilustrasi sintetis ' . fake()->words(3, true),
            'is_primary' => false,
            'sort_order' => 0,
            'width' => 800,
            'height' => 600,
            'file_size_bytes' => 64000,
        ];
    }

    public function primary(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_primary' => true,
        ]);
    }
}
