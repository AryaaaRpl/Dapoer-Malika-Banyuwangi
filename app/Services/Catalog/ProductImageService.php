<?php

namespace App\Services\Catalog;

use App\Models\FailedImageDeletion;
use App\Models\Product;
use App\Models\ProductImage;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProductImageService
{
    /**
     * Upload one or more validated image files for a product.
     * Never silently replaces an existing primary image.
     *
     * @param  list<UploadedFile>  $files
     * @return list<ProductImage>
     */
    public function upload(Product $product, array $files): array
    {
        $disk = (string) config('catalog.image_disk', 'public');
        $preparedFiles = [];

        try {
            foreach ($files as $file) {
                $preparedFiles[] = $this->processAndStoreFile($file, $disk);
            }

            return DB::transaction(function () use ($product, $disk, $preparedFiles): array {
                $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
                $nextOrder = ((int) $lockedProduct->images()->max('sort_order')) + 1;
                $hasPrimary = $lockedProduct->images()->where('is_primary', true)->exists();
                $created = [];

                foreach ($preparedFiles as $meta) {
                    $assignPrimary = ! $hasPrimary;
                    if ($assignPrimary) {
                        $hasPrimary = true;
                    }

                    $created[] = ProductImage::create([
                        'product_id' => $lockedProduct->id,
                        'disk' => $disk,
                        'path' => $meta['path'],
                        'alt_text' => null,
                        'is_primary' => $assignPrimary,
                        'sort_order' => $nextOrder++,
                        'width' => $meta['width'],
                        'height' => $meta['height'],
                        'file_size_bytes' => $meta['size'],
                    ]);
                }

                return $created;
            });
        } catch (Throwable $exception) {
            foreach ($preparedFiles as $meta) {
                $this->safeDeletePhysicalFile($disk, $meta['path']);
            }

            throw $exception;
        }
    }

    public function setPrimary(Product $product, ProductImage $image): ProductImage
    {
        if ($image->product_id !== $product->id) {
            throw new DomainException('Gambar tidak termasuk dalam produk yang dipilih.');
        }

        return DB::transaction(function () use ($product, $image): ProductImage {
            $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            if ($image->is_primary) {
                return $image;
            }

            // Unset previous primary before setting new primary so `uq_product_images_primary` is preserved.
            ProductImage::query()
                ->where('product_id', $lockedProduct->id)
                ->where('is_primary', true)
                ->update(['is_primary' => false]);

            $lockedImage = ProductImage::query()
                ->where('product_id', $lockedProduct->id)
                ->whereKey($image->id)
                ->firstOrFail();

            $lockedImage->is_primary = true;
            $lockedImage->save();

            return $lockedImage->refresh();
        });
    }

    /**
     * Reorder gallery images without changing `is_primary`.
     *
     * @param  list<int>  $orderedImageIds
     */
    public function reorder(Product $product, array $orderedImageIds): void
    {
        DB::transaction(function () use ($product, $orderedImageIds): void {
            $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $existingIds = $lockedProduct->images()->pluck('id')->all();

            $validOrderedIds = array_values(array_intersect($orderedImageIds, $existingIds));
            $missingIds = array_values(array_diff($existingIds, $validOrderedIds));
            $finalOrder = array_merge($validOrderedIds, $missingIds);

            foreach ($finalOrder as $index => $imageId) {
                ProductImage::query()
                    ->where('product_id', $lockedProduct->id)
                    ->whereKey($imageId)
                    ->update(['sort_order' => $index]);
            }
        });
    }

    /**
     * Delete an image atomically; promote next image (sort_order ASC, id ASC) if primary,
     * reject if deleting the last image of a Published product, and delete physical file after commit.
     */
    public function delete(Product $product, ProductImage $image): void
    {
        if ($image->product_id !== $product->id) {
            throw new DomainException('Gambar tidak termasuk dalam produk yang dipilih.');
        }

        DB::transaction(function () use ($product, $image): void {
            $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $lockedImage = ProductImage::query()
                ->where('product_id', $lockedProduct->id)
                ->whereKey($image->id)
                ->lockForUpdate()
                ->firstOrFail();

            $remainingCount = ProductImage::query()
                ->where('product_id', $lockedProduct->id)
                ->whereKeyNot($lockedImage->id)
                ->count();

            if ($remainingCount === 0 && $lockedProduct->is_published) {
                throw new DomainException(
                    'Produk yang sedang tayang wajib memiliki minimal satu gambar. Ubah ke draf terlebih dahulu sebelum menghapus gambar terakhir.',
                );
            }

            $wasPrimary = $lockedImage->is_primary;
            $disk = $lockedImage->disk;
            $path = $lockedImage->path;

            $lockedImage->delete();

            if ($wasPrimary && $remainingCount > 0) {
                $nextPrimary = ProductImage::query()
                    ->where('product_id', $lockedProduct->id)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->first();

                if ($nextPrimary !== null) {
                    $nextPrimary->is_primary = true;
                    $nextPrimary->save();
                }
            }

            DB::afterCommit(function () use ($disk, $path): void {
                $this->safeDeletePhysicalFile($disk, $path);
            });
        });
    }

    /**
     * @return array{path: string, width: ?int, height: ?int, size: ?int}
     */
    private function processAndStoreFile(UploadedFile $file, string $disk): array
    {
        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw new DomainException('Berkas gambar tidak dapat dibaca.');
        }

        $imageInfo = @getimagesize($realPath);
        if ($imageInfo === false) {
            throw new DomainException('Berkas yang diunggah bukan gambar yang valid.');
        }

        $width = isset($imageInfo[0]) ? (int) $imageInfo[0] : null;
        $height = isset($imageInfo[1]) ? (int) $imageInfo[1] : null;
        $mime = (string) ($imageInfo['mime'] ?? '');

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new DomainException('Format gambar harus berupa JPG, PNG, atau WebP.');
        }

        $webpBinary = $this->convertToWebp($realPath, $mime);
        if ($webpBinary !== null) {
            $path = 'products/' . Str::uuid()->toString() . '.webp';
            if (! Storage::disk($disk)->put($path, $webpBinary)) {
                throw new \RuntimeException("Gagal menyimpan berkas gambar ke disk [{$disk}].");
            }
            $size = strlen($webpBinary);

            return [
                'path' => $path,
                'width' => $width,
                'height' => $height,
                'size' => $size,
            ];
        }

        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        };
        $path = 'products/' . Str::uuid()->toString() . '.' . $extension;
        $contents = file_get_contents($realPath);
        if ($contents === false) {
            throw new DomainException('Gagal membaca konten gambar.');
        }

        if (! Storage::disk($disk)->put($path, $contents)) {
            throw new \RuntimeException("Gagal menyimpan berkas gambar ke disk [{$disk}].");
        }

        return [
            'path' => $path,
            'width' => $width,
            'height' => $height,
            'size' => strlen($contents),
        ];
    }

    private function convertToWebp(string $realPath, string $mime): ?string
    {
        if (! function_exists('imagewebp')) {
            return null;
        }

        $resource = match ($mime) {
            'image/jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($realPath) : false,
            'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($realPath) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
            default => false,
        };

        if ($resource === false) {
            return null;
        }

        try {
            if ($mime === 'image/png') {
                imagepalettetotruecolor($resource);
                imagealphablending($resource, true);
                imagesavealpha($resource, true);
            }

            ob_start();
            $quality = (int) config('catalog.image_webp_quality', 82);
            $written = imagewebp($resource, null, $quality);
            $binary = ob_get_clean();

            return ($written && is_string($binary) && $binary !== '') ? $binary : null;
        } finally {
            imagedestroy($resource);
        }
    }

    private function safeDeletePhysicalFile(string $disk, string $path): void
    {
        try {
            $storage = Storage::disk($disk);
            if ($storage->exists($path)) {
                $deleted = $storage->delete($path);
                if (! $deleted && $storage->exists($path)) {
                    throw new \RuntimeException('Storage::delete() returned false.');
                }
            }
        } catch (Throwable $exception) {
            Log::error('Failed to delete product image file from storage.', [
                'disk' => $disk,
                'path' => $path,
                'error' => $exception->getMessage(),
            ]);

            $this->recordFailedDeletion($disk, $path, $exception->getMessage());
        }
    }

    private function recordFailedDeletion(string $disk, string $path, string $errorMessage): void
    {
        try {
            $now = now();
            $inserted = FailedImageDeletion::query()->insertOrIgnore([
                'disk' => $disk,
                'path' => $path,
                'attempts' => 1,
                'last_error' => $errorMessage,
                'last_attempted_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($inserted === 0) {
                FailedImageDeletion::query()
                    ->where('disk', $disk)
                    ->where('path', $path)
                    ->increment('attempts', 1, [
                        'last_error' => $errorMessage,
                        'last_attempted_at' => $now,
                        'updated_at' => $now,
                    ]);
            }
        } catch (Throwable $recordException) {
            Log::critical('Failed to persist failed_image_deletions record.', [
                'disk' => $disk,
                'path' => $path,
                'error' => $recordException->getMessage(),
            ]);
        }
    }
}
