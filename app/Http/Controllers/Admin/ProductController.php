<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\ProductLifecycleService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductLifecycleService $lifecycleService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->integer('category');
        $rawLifecycle = (string) $request->query('lifecycle', 'active');
        $lifecycle = in_array($rawLifecycle, ['active', 'published', 'draft', 'archived', 'trashed'], true)
            ? $rawLifecycle
            : 'active';

        $query = Product::query()
            ->with(['category', 'primaryImage'])
            ->withCount('images');

        if ($lifecycle === 'trashed') {
            $query->onlyTrashed();
        } elseif ($lifecycle === 'archived') {
            $query->whereNotNull('archived_at');
        } elseif ($lifecycle === 'published') {
            $query->whereNull('archived_at')->where('is_published', true);
        } elseif ($lifecycle === 'draft') {
            $query->whereNull('archived_at')->where('is_published', false);
        } else {
            $query->whereNull('archived_at');
        }

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        if ($search !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $query->where(function ($sub) use ($escaped): void {
                $sub->whereRaw("name LIKE ? ESCAPE '!'", ["%{$escaped}%"])
                    ->orWhereRaw("slug LIKE ? ESCAPE '!'", ["%{$escaped}%"]);
            });
        }

        $products = $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        return view('pages.admin.products.index', [
            'products' => $products,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $categoryId,
            'lifecycle' => $lifecycle,
        ]);
    }

    public function create(): View
    {
        $categories = Category::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        return view('pages.admin.products.create', [
            'categories' => $categories,
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = $this->lifecycleService->create($request->validated());

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', "Produk \"{$product->name}\" berhasil dibuat sebagai Draf. Unggah gambar sebelum menayangkan.");
    }

    public function edit(Product $product): View
    {
        $product->load(['category', 'images']);

        $categories = Category::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        return view('pages.admin.products.edit', [
            'product' => $product,
            'categories' => $categories,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $updated = $this->lifecycleService->update($product, $request->validated());

        return redirect()
            ->route('admin.products.edit', $updated)
            ->with('status', "Produk \"{$updated->name}\" berhasil diperbarui.");
    }

    public function publish(Product $product): RedirectResponse
    {
        return $this->runLifecycleAction(
            fn () => $this->lifecycleService->publish($product),
            "Produk \"{$product->name}\" berhasil ditayangkan.",
        );
    }

    public function unpublish(Product $product): RedirectResponse
    {
        return $this->runLifecycleAction(
            fn () => $this->lifecycleService->unpublish($product),
            "Produk \"{$product->name}\" dikembalikan ke Draf.",
        );
    }

    public function archive(Product $product): RedirectResponse
    {
        return $this->runLifecycleAction(
            fn () => $this->lifecycleService->archive($product),
            "Produk \"{$product->name}\" berhasil diarsipkan.",
        );
    }

    public function unarchive(Product $product): RedirectResponse
    {
        return $this->runLifecycleAction(
            fn () => $this->lifecycleService->unarchive($product),
            "Produk \"{$product->name}\" dikeluarkan dari arsip ke status Draf.",
        );
    }

    public function destroy(Product $product): RedirectResponse
    {
        try {
            $name = $product->name;
            $this->lifecycleService->softDelete($product);

            return redirect()
                ->route('admin.products.index')
                ->with('status', "Produk \"{$name}\" dipindahkan ke tempat sampah.");
        } catch (DomainException $exception) {
            return back()->withErrors(['lifecycle' => $exception->getMessage()]);
        }
    }

    public function restore(Product $product): RedirectResponse
    {
        return $this->runLifecycleAction(
            fn () => $this->lifecycleService->restore($product),
            "Produk \"{$product->name}\" berhasil dipulihkan ke status Draf.",
        );
    }

    private function runLifecycleAction(callable $callback, string $successMessage): RedirectResponse
    {
        try {
            $callback();

            return back()->with('status', $successMessage);
        } catch (DomainException $exception) {
            return back()->withErrors(['lifecycle' => $exception->getMessage()]);
        }
    }
}
