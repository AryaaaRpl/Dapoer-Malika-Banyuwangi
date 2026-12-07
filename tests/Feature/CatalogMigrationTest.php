<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CatalogMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_migration_creates_catalog_tables_with_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('categories'));
        $this->assertTrue(Schema::hasColumns('categories', [
            'id', 'name', 'slug', 'description', 'sort_order', 'is_active', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasTable('products'));
        $this->assertTrue(Schema::hasColumns('products', [
            'id', 'category_id', 'name', 'slug', 'active_slug', 'description', 'price',
            'is_available', 'is_published', 'is_featured', 'meta_title', 'meta_description',
            'archived_at', 'deleted_at', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasTable('product_images'));
        $this->assertTrue(Schema::hasColumns('product_images', [
            'id', 'product_id', 'disk', 'path', 'alt_text', 'is_primary', 'primary_product_id',
            'sort_order', 'width', 'height', 'file_size_bytes', 'created_at', 'updated_at',
        ]));
    }

    public function test_catalog_migrations_can_be_rolled_back_and_rerun_cleanly(): void
    {
        $rollbackExit = Artisan::call('migrate:rollback', ['--step' => 4, '--no-interaction' => true]);
        $this->assertSame(0, $rollbackExit);

        $this->assertFalse(Schema::hasTable('failed_image_deletions'));
        $this->assertFalse(Schema::hasTable('product_images'));
        $this->assertFalse(Schema::hasTable('products'));
        $this->assertFalse(Schema::hasTable('categories'));

        $rerunExit = Artisan::call('migrate', ['--no-interaction' => true]);
        $this->assertSame(0, $rerunExit);

        $this->assertTrue(Schema::hasTable('categories'));
        $this->assertTrue(Schema::hasTable('products'));
        $this->assertTrue(Schema::hasTable('product_images'));
        $this->assertTrue(Schema::hasTable('failed_image_deletions'));
    }

    public function test_foreign_key_constraints_reject_orphaned_products_and_images(): void
    {
        $this->expectException(QueryException::class);

        DB::table('products')->insert([
            'category_id' => 999999,
            'name' => 'Orphan Product',
            'slug' => 'orphan-product',
            'description' => 'Test',
            'price' => 10000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_foreign_key_constraint_rejects_orphaned_product_image(): void
    {
        $this->expectException(QueryException::class);

        DB::table('product_images')->insert([
            'product_id' => 999999,
            'disk' => 'public',
            'path' => 'products/missing.webp',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_category_cannot_be_deleted_while_referenced_by_product(): void
    {
        $categoryId = $this->insertCategory('kue-basah');
        $this->insertProduct($categoryId, 'klepon-manis', 12000);

        $this->expectException(QueryException::class);
        DB::table('categories')->where('id', $categoryId)->delete();
    }

    public function test_product_cannot_be_hard_deleted_while_referenced_by_product_images(): void
    {
        $categoryId = $this->insertCategory('nasi-kotak');
        $productId = $this->insertProduct($categoryId, 'nasi-kuning', 25000);

        DB::table('product_images')->insert([
            'product_id' => $productId,
            'disk' => 'public',
            'path' => 'products/nasi-kuning.webp',
            'is_primary' => true,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);
        DB::table('products')->where('id', $productId)->delete();
    }

    public function test_category_slug_must_be_unique(): void
    {
        $this->insertCategory('minuman');

        $this->expectException(QueryException::class);
        $this->insertCategory('minuman');
    }

    public function test_product_price_has_no_default_and_cannot_be_omitted(): void
    {
        $categoryId = $this->insertCategory('snack-box');

        $this->expectException(QueryException::class);
        DB::table('products')->insert([
            'category_id' => $categoryId,
            'name' => 'Tanpa Harga',
            'slug' => 'tanpa-harga',
            'description' => 'Test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_active_slug_enforces_uniqueness_across_draft_published_and_archived_but_allows_reuse_after_soft_delete(): void
    {
        $categoryId = $this->insertCategory('kue-kering');

        $archivedId = $this->insertProduct($categoryId, 'nastar-spesial', 65000, [
            'archived_at' => now(),
        ]);

        $archivedRow = DB::table('products')->where('id', $archivedId)->first();
        $this->assertSame('nastar-spesial', $archivedRow->active_slug);

        // Archived product still reserves active_slug
        $duplicateBlocked = false;
        try {
            $this->insertProduct($categoryId, 'nastar-spesial', 70000);
        } catch (QueryException) {
            $duplicateBlocked = true;
        }
        $this->assertTrue($duplicateBlocked, 'Archived product must still reserve active_slug.');

        // Soft deleting clears active_slug, allowing reuse
        DB::table('products')->where('id', $archivedId)->update([
            'archived_at' => null,
            'is_published' => false,
            'deleted_at' => now(),
        ]);
        $trashedRow = DB::table('products')->where('id', $archivedId)->first();
        $this->assertNull($trashedRow->active_slug);

        $replacementId = $this->insertProduct($categoryId, 'nastar-spesial', 75000);
        $this->assertGreaterThan(0, $replacementId);

        // Attempting to restore old product while slug is held by replacement must fail
        $this->expectException(QueryException::class);
        DB::table('products')->where('id', $archivedId)->update([
            'deleted_at' => null,
        ]);
    }

    public function test_primary_product_id_allows_multiple_non_primary_images_but_at_most_one_primary_per_product(): void
    {
        $categoryId = $this->insertCategory('lauk-pauk');
        $productA = $this->insertProduct($categoryId, 'ayam-betutu', 45000);
        $productB = $this->insertProduct($categoryId, 'sate-lilit', 40000);

        DB::table('product_images')->insert([
            [
                'product_id' => $productA,
                'disk' => 'public',
                'path' => 'products/a-1.webp',
                'is_primary' => true,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => $productA,
                'disk' => 'public',
                'path' => 'products/a-2.webp',
                'is_primary' => false,
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => $productA,
                'disk' => 'public',
                'path' => 'products/a-3.webp',
                'is_primary' => false,
                'sort_order' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => $productB,
                'disk' => 'public',
                'path' => 'products/b-1.webp',
                'is_primary' => true,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $primaryRow = DB::table('product_images')->where('path', 'products/a-1.webp')->first();
        $secondaryRow = DB::table('product_images')->where('path', 'products/a-2.webp')->first();
        $this->assertSame($productA, (int) $primaryRow->primary_product_id);
        $this->assertNull($secondaryRow->primary_product_id);

        $this->expectException(QueryException::class);
        DB::table('product_images')->insert([
            'product_id' => $productA,
            'disk' => 'public',
            'path' => 'products/a-second-primary.webp',
            'is_primary' => true,
            'sort_order' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertCategory(string $slug): int
    {
        return (int) DB::table('categories')->insertGetId([
            'name' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'is_active' => true,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function insertProduct(int $categoryId, string $slug, int $price, array $overrides = []): int
    {
        return (int) DB::table('products')->insertGetId(array_merge([
            'category_id' => $categoryId,
            'name' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'description' => 'Deskripsi produk',
            'price' => $price,
            'is_available' => true,
            'is_published' => false,
            'is_featured' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
