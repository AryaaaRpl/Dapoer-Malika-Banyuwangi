<?php

namespace Tests\Feature;

use App\Models\FailedImageDeletion;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\Catalog\ProductImageService;
use DomainException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductGalleryTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsLocalDevAdmin(): User
    {
        $this->app->detectEnvironment(fn () => 'local');
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');

        $user = User::factory()->create(['email' => 'dev-admin@example.test']);
        $this->actingAs($user);
        $this->withSession(['_token' => 'test-csrf-token']);
        $this->withHeader('X-CSRF-TOKEN', 'test-csrf-token');

        return $user;
    }

    public function test_guest_and_non_admin_cannot_mutate_gallery(): void
    {
        $this->withoutVite();
        $product = Product::factory()->create();

        $this->post(route('admin.products.images.store', $product), [])
            ->assertRedirect(route('admin.login'));

        $this->app->detectEnvironment(fn () => 'local');
        Config::set('admin.dev_admin_email', 'dev-admin@example.test');
        $other = User::factory()->create(['email' => 'other@example.test']);

        $this->actingAs($other)
            ->withSession(['_token' => 'test-csrf-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-csrf-token')
            ->post(route('admin.products.images.store', $product), [])
            ->assertForbidden();
    }

    public function test_upload_validates_files_and_does_not_silently_replace_primary_image(): void
    {
        Storage::fake('public');
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $product = Product::factory()->create();
        $existingPrimary = ProductImage::factory()->primary()->for($product, 'product')->create([
            'sort_order' => 0,
        ]);

        // Reject spoofed non-image file
        $fakePhp = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $this->post(route('admin.products.images.store', $product), [
            'images' => [$fakePhp],
        ])->assertSessionHasErrors('images.0');

        // Upload 2 real images
        $img1 = UploadedFile::fake()->image('foto-1.jpg', 600, 400);
        $img2 = UploadedFile::fake()->image('foto-2.png', 600, 400);

        $this->post(route('admin.products.images.store', $product), [
            'images' => [$img1, $img2],
        ])->assertSessionHasNoErrors();

        $images = $product->images()->get();
        $this->assertCount(3, $images);
        $this->assertTrue($existingPrimary->fresh()->is_primary);
        $this->assertSame(1, $images->where('is_primary', true)->count());

        foreach ($images->where('id', '!=', $existingPrimary->id) as $uploadedImage) {
            Storage::disk('public')->assertExists($uploadedImage->path);
        }
    }

    public function test_set_primary_and_reorder_preserve_single_primary_invariant(): void
    {
        Storage::fake('public');
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $product = Product::factory()->create();
        $imgA = ProductImage::factory()->primary()->for($product, 'product')->create(['sort_order' => 0]);
        $imgB = ProductImage::factory()->for($product, 'product')->create(['sort_order' => 1]);
        $imgC = ProductImage::factory()->for($product, 'product')->create(['sort_order' => 2]);

        $this->patch(route('admin.products.images.primary', [$product, $imgC]))
            ->assertSessionHasNoErrors();

        $this->assertFalse($imgA->fresh()->is_primary);
        $this->assertTrue($imgC->fresh()->is_primary);

        // Reorder must not change primary
        $this->patch(route('admin.products.images.reorder', $product), [
            'order' => [$imgB->id, $imgC->id, $imgA->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$imgB->id, $imgC->id, $imgA->id], $product->images()->pluck('id')->all());
        $this->assertTrue($imgC->fresh()->is_primary);
        $this->assertFalse($imgB->fresh()->is_primary);
    }

    public function test_deleting_primary_promotes_next_by_sort_order_then_id_and_deletes_file_after_commit(): void
    {
        Storage::fake('public');
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $product = Product::factory()->create();
        Storage::disk('public')->put('products/p1.webp', 'img1');
        Storage::disk('public')->put('products/p2.webp', 'img2');
        Storage::disk('public')->put('products/p3.webp', 'img3');

        $primary = ProductImage::factory()->primary()->for($product, 'product')->create([
            'path' => 'products/p1.webp',
            'sort_order' => 0,
        ]);
        // Tie on sort_order = 1 -> smallest id ($tieFirst) must win
        $tieFirst = ProductImage::factory()->for($product, 'product')->create([
            'path' => 'products/p2.webp',
            'sort_order' => 1,
        ]);
        $tieSecond = ProductImage::factory()->for($product, 'product')->create([
            'path' => 'products/p3.webp',
            'sort_order' => 1,
        ]);

        $this->delete(route('admin.products.images.destroy', [$product, $primary]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('product_images', ['id' => $primary->id]);
        Storage::disk('public')->assertMissing('products/p1.webp');
        $this->assertTrue($tieFirst->fresh()->is_primary);
        $this->assertFalse($tieSecond->fresh()->is_primary);
    }

    public function test_deleting_last_image_on_published_product_is_rejected_and_storage_cleanup_runs_only_after_commit(): void
    {
        Storage::fake('public');
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $product = Product::factory()->published()->create();
        Storage::disk('public')->put('products/sole.webp', 'sole-content');
        $soleImage = ProductImage::factory()->primary()->for($product, 'product')->create([
            'path' => 'products/sole.webp',
            'sort_order' => 0,
        ]);

        // Rejected while Published
        $this->delete(route('admin.products.images.destroy', [$product, $soleImage]))
            ->assertSessionHasErrors('gallery');
        $this->assertDatabaseHas('product_images', ['id' => $soleImage->id]);
        Storage::disk('public')->assertExists('products/sole.webp');

        // Simulated rollback: if deleting fails inside transaction, file must NOT be deleted
        ProductImage::deleting(static function (): bool {
            throw new DomainException('Simulated DB delete failure');
        });
        $product->update(['is_published' => false]);

        try {
            app(ProductImageService::class)->delete($product->fresh(), $soleImage->fresh());
        } catch (DomainException) {
            // expected
        }
        ProductImage::flushEventListeners();
        Storage::disk('public')->assertExists('products/sole.webp');

        // Now actual delete on Draft succeeds and removes file after commit
        $this->delete(route('admin.products.images.destroy', [$product, $soleImage]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('product_images', ['id' => $soleImage->id]);
        Storage::disk('public')->assertMissing('products/sole.webp');
    }

    public function test_failed_physical_deletion_persists_record_and_cleanup_command_supports_dry_run_and_safe_retry(): void
    {
        Storage::fake('public');
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $product = Product::factory()->create();
        Storage::disk('public')->put('products/orphan-retry.webp', 'orphan-bytes');
        $image = ProductImage::factory()->for($product, 'product')->create([
            'disk' => 'public',
            'path' => 'products/orphan-retry.webp',
        ]);

        // Simulate Storage::disk('public')->delete() failing once after DB commit
        $failingDisk = \Mockery::mock(FilesystemAdapter::class);
        $failingDisk->shouldReceive('exists')->with('products/orphan-retry.webp')->andReturn(true);
        $failingDisk->shouldReceive('delete')->with('products/orphan-retry.webp')->andThrow(new \RuntimeException('Simulated I/O failure'));

        $realDisk = Storage::disk('public');
        Storage::set('public', $failingDisk);

        $this->delete(route('admin.products.images.destroy', [$product, $image]))
            ->assertSessionHasNoErrors();

        // DB record is deleted, failed deletion is durably persisted
        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        $this->assertDatabaseHas('failed_image_deletions', [
            'disk' => 'public',
            'path' => 'products/orphan-retry.webp',
            'attempts' => 1,
        ]);

        // Restore real fake disk for Artisan cleanup verification
        Storage::set('public', $realDisk);
        Storage::disk('public')->assertExists('products/orphan-retry.webp');

        // Also seed a referenced path + an unsafe path that must never be deleted
        $referencedImage = ProductImage::factory()->for($product, 'product')->create([
            'disk' => 'public',
            'path' => 'products/still-used.webp',
        ]);
        Storage::disk('public')->put('products/still-used.webp', 'keep-me');
        FailedImageDeletion::create([
            'disk' => 'public',
            'path' => 'products/still-used.webp',
            'attempts' => 1,
            'last_error' => 'stale entry',
        ]);
        FailedImageDeletion::create([
            'disk' => 'public',
            'path' => '../.env',
            'attempts' => 1,
            'last_error' => 'unsafe',
        ]);

        // Dry-run leaves orphan file and queue row intact
        $dryCode = Artisan::call('catalog:cleanup-orphan-images', ['--dry-run' => true]);
        $this->assertSame(0, $dryCode);
        Storage::disk('public')->assertExists('products/orphan-retry.webp');
        $this->assertDatabaseHas('failed_image_deletions', ['path' => 'products/orphan-retry.webp']);

        // Actual run deletes unreferenced orphan, leaves referenced file intact, skips unsafe path
        $runCode = Artisan::call('catalog:cleanup-orphan-images');
        $this->assertSame(0, $runCode);
        Storage::disk('public')->assertMissing('products/orphan-retry.webp');
        Storage::disk('public')->assertExists('products/still-used.webp');
        $this->assertDatabaseMissing('failed_image_deletions', ['path' => 'products/orphan-retry.webp']);
        $this->assertDatabaseMissing('failed_image_deletions', ['path' => $referencedImage->path]);
        $this->assertDatabaseHas('failed_image_deletions', ['path' => '../.env']);
    }

    public function test_repeated_physical_deletion_failure_atomically_increments_existing_record(): void
    {
        Storage::fake('public');
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $product = Product::factory()->create();
        $path = 'products/atomic-retry.webp';
        $originalCreatedAt = now()->subHour();

        \Illuminate\Support\Facades\DB::table('failed_image_deletions')->insert([
            'disk' => 'public',
            'path' => $path,
            'attempts' => 2,
            'last_error' => 'Initial failure',
            'last_attempted_at' => $originalCreatedAt,
            'created_at' => $originalCreatedAt,
            'updated_at' => $originalCreatedAt,
        ]);

        Storage::disk('public')->put($path, 'orphan-bytes');
        $image = ProductImage::factory()->for($product, 'product')->create([
            'disk' => 'public',
            'path' => $path,
        ]);

        $failingDisk = \Mockery::mock(FilesystemAdapter::class);
        $failingDisk->shouldReceive('exists')->with($path)->andReturn(true);
        $failingDisk->shouldReceive('delete')->with($path)->andThrow(new \RuntimeException('Second failure'));

        Storage::set('public', $failingDisk);

        $this->delete(route('admin.products.images.destroy', [$product, $image]))
            ->assertSessionHasNoErrors();

        $records = FailedImageDeletion::query()
            ->where('disk', 'public')
            ->where('path', $path)
            ->get();

        $this->assertCount(1, $records);
        $this->assertSame(3, $records->first()->attempts);
        $this->assertSame('Second failure', $records->first()->last_error);
        $this->assertSame($originalCreatedAt->timestamp, $records->first()->created_at->timestamp);
    }

    public function test_storage_put_returning_false_aborts_upload_and_creates_no_orphaned_records(): void
    {
        Storage::fake('public');
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $product = Product::factory()->create();
        $img = UploadedFile::fake()->image('fail-write.jpg', 300, 300);

        $failingDisk = \Mockery::mock(FilesystemAdapter::class);
        $failingDisk->shouldReceive('put')->once()->andReturn(false);
        Storage::set('public', $failingDisk);

        $this->withoutExceptionHandling();
        $this->expectException(\RuntimeException::class);

        try {
            $this->post(route('admin.products.images.store', $product), [
                'images' => [$img],
            ]);
        } finally {
            $this->assertSame(0, $product->images()->count());
        }
    }

    public function test_cross_product_gallery_idor_is_rejected_for_primary_delete_and_reorder(): void
    {
        Storage::fake('public');
        $this->withoutVite();
        $this->actingAsLocalDevAdmin();

        $productA = Product::factory()->create();
        $productB = Product::factory()->create();

        $imageA = ProductImage::factory()->primary()->for($productA, 'product')->create(['sort_order' => 0]);
        $imageB = ProductImage::factory()->primary()->for($productB, 'product')->create(['sort_order' => 0]);

        $this->patch(route('admin.products.images.primary', [$productA, $imageB]))
            ->assertSessionHasErrors('gallery');
        $this->assertTrue($imageA->fresh()->is_primary);

        $this->delete(route('admin.products.images.destroy', [$productA, $imageB]))
            ->assertSessionHasErrors('gallery');
        $this->assertDatabaseHas('product_images', ['id' => $imageB->id]);

        $this->patch(route('admin.products.images.reorder', $productA), [
            'order' => [$imageB->id, $imageA->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, $imageB->fresh()->sort_order);
        $this->assertSame(0, $imageA->fresh()->sort_order);
    }
}
