<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\Catalog\CategoryService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $categories = Category::query()
            ->withCount(['products' => fn ($query) => $query->withTrashed()])
            ->when($search !== '', function ($query) use ($search): void {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
                $query->where(function ($sub) use ($escaped): void {
                    $sub->whereRaw("name LIKE ? ESCAPE '!'", ["%{$escaped}%"])
                        ->orWhereRaw("slug LIKE ? ESCAPE '!'", ["%{$escaped}%"]);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('pages.admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('pages.admin.categories.create');
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = $this->categoryService->create($request->validated());

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Kategori \"{$category->name}\" berhasil dibuat.");
    }

    public function edit(Category $category): View
    {
        return view('pages.admin.categories.edit', [
            'category' => $category,
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $updated = $this->categoryService->update($category, $request->validated());

        return redirect()
            ->route('admin.categories.edit', $updated)
            ->with('status', "Kategori \"{$updated->name}\" berhasil diperbarui.");
    }

    public function toggleActive(Category $category): RedirectResponse
    {
        $updated = $this->categoryService->toggleActive($category);
        $stateLabel = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Kategori \"{$updated->name}\" berhasil {$stateLabel}.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        try {
            $name = $category->name;
            $this->categoryService->delete($category);

            return redirect()
                ->route('admin.categories.index')
                ->with('status', "Kategori \"{$name}\" berhasil dihapus.");
        } catch (DomainException $exception) {
            return back()->withErrors(['category' => $exception->getMessage()]);
        } catch (QueryException $exception) {
            $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
            if ($sqlState === '23000') {
                return back()->withErrors(['category' => 'Kategori tidak dapat dihapus karena masih direferensikan oleh produk.']);
            }

            throw $exception;
        }
    }
}
