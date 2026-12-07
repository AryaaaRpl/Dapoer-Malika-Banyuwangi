<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReorderProductImagesRequest;
use App\Http\Requests\Admin\UploadProductImagesRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Catalog\ProductImageService;
use DomainException;
use Illuminate\Http\RedirectResponse;

class ProductImageController extends Controller
{
    public function __construct(
        private readonly ProductImageService $imageService,
    ) {}

    public function store(UploadProductImagesRequest $request, Product $product): RedirectResponse
    {
        try {
            /** @var list<\Illuminate\Http\UploadedFile> $files */
            $files = $request->file('images', []);
            $uploaded = $this->imageService->upload($product, $files);
            $count = count($uploaded);

            return back()->with('status', "{$count} gambar berhasil diunggah.");
        } catch (DomainException $exception) {
            return back()->withErrors(['images' => $exception->getMessage()]);
        }
    }

    public function setPrimary(Product $product, ProductImage $image): RedirectResponse
    {
        try {
            $this->imageService->setPrimary($product, $image);

            return back()->with('status', 'Gambar utama berhasil diperbarui.');
        } catch (DomainException $exception) {
            return back()->withErrors(['gallery' => $exception->getMessage()]);
        }
    }

    public function reorder(ReorderProductImagesRequest $request, Product $product): RedirectResponse
    {
        /** @var list<int|string> $rawOrder */
        $rawOrder = $request->validated('order');
        $orderedIds = array_map(static fn (int|string $id): int => (int) $id, $rawOrder);

        $this->imageService->reorder($product, $orderedIds);

        return back()->with('status', 'Urutan galeri gambar berhasil diperbarui.');
    }

    public function destroy(Product $product, ProductImage $image): RedirectResponse
    {
        try {
            $this->imageService->delete($product, $image);

            return back()->with('status', 'Gambar berhasil dihapus.');
        } catch (DomainException $exception) {
            return back()->withErrors(['gallery' => $exception->getMessage()]);
        }
    }
}
