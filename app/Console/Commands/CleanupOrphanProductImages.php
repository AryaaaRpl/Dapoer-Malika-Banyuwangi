<?php

namespace App\Console\Commands;

use App\Models\FailedImageDeletion;
use App\Models\ProductImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CleanupOrphanProductImages extends Command
{
    protected $signature = 'catalog:cleanup-orphan-images {--dry-run : Preview actions without deleting files or records}';

    protected $description = 'Retry failed product image physical deletions safely and idempotently.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $allowedDisk = (string) config('catalog.image_disk', 'public');
        $records = FailedImageDeletion::query()->orderBy('id')->get();

        if ($records->isEmpty()) {
            $this->info('Tidak ada catatan penghapusan gambar yang gagal.');

            return self::SUCCESS;
        }

        $failedCount = 0;

        foreach ($records as $record) {
            if (! $this->isSafeTarget($record->disk, $record->path, $allowedDisk)) {
                Log::warning('Skipped unsafe failed image deletion record.', [
                    'id' => $record->id,
                    'disk' => $record->disk,
                    'path' => $record->path,
                ]);
                $this->warn("Melewati target tidak valid: [{$record->disk}] {$record->path}");
                continue;
            }

            $stillReferenced = ProductImage::query()
                ->where('disk', $record->disk)
                ->where('path', $record->path)
                ->exists();

            if ($stillReferenced) {
                Log::info('Skipped orphan deletion because path is still referenced by ProductImage.', [
                    'disk' => $record->disk,
                    'path' => $record->path,
                ]);
                if ($dryRun) {
                    $this->line("[DRY-RUN] Masih direferensikan DB, akan dibersihkan dari antrean: {$record->path}");
                } else {
                    $record->delete();
                }
                continue;
            }

            $storage = Storage::disk($record->disk);

            if (! $storage->exists($record->path)) {
                if ($dryRun) {
                    $this->line("[DRY-RUN] File sudah tidak ada di disk, akan menghapus catatan antrean: {$record->path}");
                } else {
                    $record->delete();
                    Log::info('Resolved orphan deletion record (file already absent).', [
                        'disk' => $record->disk,
                        'path' => $record->path,
                    ]);
                    $this->line("Terselesaikan (file sudah tidak ada): {$record->path}");
                }
                continue;
            }

            if ($dryRun) {
                $this->line("[DRY-RUN] Akan menghapus file yatim: [{$record->disk}] {$record->path}");
                continue;
            }

            try {
                $deleted = $storage->delete($record->path);
                if (! $deleted && $storage->exists($record->path)) {
                    throw new \RuntimeException('Storage::delete() returned false while file still exists.');
                }

                $record->delete();
                Log::info('Orphan product image deleted on retry.', [
                    'disk' => $record->disk,
                    'path' => $record->path,
                    'previous_attempts' => $record->attempts,
                ]);
                $this->info("Berhasil dihapus: {$record->path}");
            } catch (Throwable $exception) {
                $failedCount++;
                $record->attempts = $record->attempts + 1;
                $record->last_error = $exception->getMessage();
                $record->last_attempted_at = now();
                $record->save();

                Log::error('Retry failed for orphan product image deletion.', [
                    'disk' => $record->disk,
                    'path' => $record->path,
                    'attempts' => $record->attempts,
                    'error' => $exception->getMessage(),
                ]);
                $this->error("Gagal menghapus {$record->path}: {$exception->getMessage()}");
            }
        }

        return $failedCount > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function isSafeTarget(string $disk, string $path, string $allowedDisk): bool
    {
        if ($disk !== $allowedDisk) {
            return false;
        }

        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '..') || str_contains($path, '\\')) {
            return false;
        }

        return str_starts_with($path, 'products/');
    }
}
