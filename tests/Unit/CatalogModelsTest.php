<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_models_can_be_created_and_persisted_with_expected_casts_after_requery(): void
    {
        $archivedAt = now()->subDay();

        $category = Category::create([
            'name' => 'Kategori Kue',
            'slug' => 'kategori-kue',
            'description' => 'Deskripsi kategori sintetis',
            'sort_order' => '3',
            'is_active' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Sintetis',
            'slug' => 'produk-sintetis',
            'description' => 'Deskripsi produk sintetis',
            'price' => '25000',
            'is_available' => 1,
            'is_published' => 0,
            'is_featured' => 1,
            'archived_at' => $archivedAt,
        ]);

        $image = ProductImage::create([
            'product_id' => $product->id,
            'disk' => 'public',
            'path' => 'products/sintetis-1.webp',
            'alt_text' => 'Foto sintetis',
            'is_primary' => 1,
            'sort_order' => '2',
            'width' => '800',
            'height' => '600',
            'file_size_bytes' => '51200',
        ]);

        $freshCategory = Category::query()->findOrFail($category->id);
        $this->assertIsInt($freshCategory->sort_order);
        $this->assertSame(3, $freshCategory->sort_order);
        $this->assertIsBool($freshCategory->is_active);
        $this->assertTrue($freshCategory->is_active);

        $freshProduct = Product::query()->findOrFail($product->id);
        $this->assertIsInt($freshProduct->category_id);
        $this->assertIsInt($freshProduct->price);
        $this->assertSame(25000, $freshProduct->price);
        $this->assertIsBool($freshProduct->is_available);
        $this->assertTrue($freshProduct->is_available);
        $this->assertIsBool($freshProduct->is_published);
        $this->assertFalse($freshProduct->is_published);
        $this->assertIsBool($freshProduct->is_featured);
        $this->assertTrue($freshProduct->is_featured);
        $this->assertInstanceOf(CarbonInterface::class, $freshProduct->archived_at);

        $freshImage = ProductImage::query()->findOrFail($image->id);
        $this->assertIsInt($freshImage->product_id);
        $this->assertIsBool($freshImage->is_primary);
        $this->assertTrue($freshImage->is_primary);
        $this->assertIsInt($freshImage->sort_order);
        $this->assertSame(2, $freshImage->sort_order);
        $this->assertIsInt($freshImage->width);
        $this->assertIsInt($freshImage->height);
        $this->assertIsInt($freshImage->file_size_bytes);
    }

    public function test_generated_columns_cannot_be_overwritten_via_mass_assignment(): void
    {
        $category = Category::factory()->create();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Uji Generated Slug',
            'slug' => 'uji-generated-slug',
            'active_slug' => 'tampered-slug-ignored',
            'description' => 'Deskripsi',
            'price' => 15000,
        ]);

        $freshProduct = Product::query()->findOrFail($product->id);
        $this->assertSame('uji-generated-slug', $freshProduct->active_slug);

        $image = ProductImage::create([
            'product_id' => $product->id,
            'disk' => 'public',
            'path' => 'products/uji-primary.webp',
            'is_primary' => false,
            'primary_product_id' => 999999,
            'sort_order' => 0,
        ]);

        $freshImage = ProductImage::query()->findOrFail($image->id);
        $this->assertNull($freshImage->primary_product_id);
    }

    public function test_category_product_and_image_relationships_and_factory_chains_work(): void
    {
        $image = ProductImage::factory()->primary()->create();
        $product = $image->product;
        $category = $product->category;

        $this->assertInstanceOf(Product::class, $product);
        $this->assertInstanceOf(Category::class, $category);
        $this->assertTrue($category->products->contains($product));

        $secondarySecond = ProductImage::factory()->for($product, 'product')->create(['sort_order' => 2]);
        $secondaryFirst = ProductImage::factory()->for($product, 'product')->create(['sort_order' => 1]);

        $product->refresh();
        $this->assertCount(3, $product->images);
        $this->assertSame([$image->id, $secondaryFirst->id, $secondarySecond->id], $product->images->pluck('id')->all());
        $this->assertSame($image->id, $product->primaryImage?->id);
    }

    public function test_deactivating_category_does_not_mutate_product_lifecycle_fields(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->for($category, 'category')->published()->create();

        $category->update(['is_active' => false]);

        $freshProduct = $product->fresh();
        $this->assertTrue($freshProduct->is_published);
        $this->assertNull($freshProduct->archived_at);
        $this->assertNull($freshProduct->deleted_at);
    }

    public function test_eager_loading_prevents_n_plus_one_queries_across_relations(): void
    {
        $category = Category::factory()->create();
        $products = Product::factory()->count(3)->for($category, 'category')->create();

        foreach ($products as $product) {
            ProductImage::factory()->primary()->for($product, 'product')->create(['sort_order' => 0]);
            ProductImage::factory()->for($product, 'product')->create(['sort_order' => 1]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $loaded = Product::query()
            ->with(['category', 'images', 'primaryImage'])
            ->get();

        foreach ($loaded as $item) {
            $categoryName = $item->category->name;
            $imageCount = $item->images->count();
            $primaryPath = $item->primaryImage?->path;

            $this->assertNotEmpty($categoryName);
            $this->assertSame(2, $imageCount);
            $this->assertNotEmpty($primaryPath);
        }

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // 1 (products) + 1 (categories) + 1 (images) + 1 (primaryImage) = 4 queries total, regardless of N=3.
        $this->assertSame(4, $queryCount);
    }
}
