<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $request->session()->forget('admin_public_preview');

        $productsAvailable = Schema::hasTable('products');
        $categoriesAvailable = Schema::hasTable('categories');
        $whatsappAvailable = Schema::hasTable('whatsapp_template_contexts')
            && Schema::hasTable('whatsapp_templates');

        $productMetrics = $productsAvailable
            ? $this->fetchProductMetrics()
            : [
                'total' => null,
                'published' => null,
                'draft' => null,
                'archived' => null,
                'soft_deleted' => null,
            ];

        $categoryMetrics = $categoriesAvailable
            ? $this->fetchCategoryMetrics()
            : [
                'total' => null,
                'active' => null,
            ];

        $recentProducts = $productsAvailable
            ? $this->fetchRecentProducts($categoriesAvailable)
            : [];

        $whatsappMetrics = $whatsappAvailable
            ? $this->fetchWhatsAppMetrics()
            : [
                'contexts' => null,
                'active_templates' => null,
            ];

        return view('pages.admin.dashboard', [
            'userName' => (string) ($request->user()?->name ?? 'Admin'),
            'isLocalEnvironment' => app()->environment('local'),
            'productsAvailable' => $productsAvailable,
            'categoriesAvailable' => $categoriesAvailable,
            'whatsappAvailable' => $whatsappAvailable,
            'productMetrics' => $productMetrics,
            'categoryMetrics' => $categoryMetrics,
            'whatsappMetrics' => $whatsappMetrics,
            'recentProducts' => $recentProducts,
        ]);
    }

    public function enterPublicPreview(Request $request): RedirectResponse
    {
        $request->session()->put('admin_public_preview', true);

        return redirect()->route('home');
    }

    /**
     * @return array{total: int, published: int, draft: int, archived: int, soft_deleted: int}
     */
    private function fetchProductMetrics(): array
    {
        $row = DB::table('products')
            ->selectRaw('
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN deleted_at IS NULL AND archived_at IS NULL AND is_published = 1 THEN 1 ELSE 0 END), 0) AS published,
                COALESCE(SUM(CASE WHEN deleted_at IS NULL AND archived_at IS NULL AND is_published = 0 THEN 1 ELSE 0 END), 0) AS draft,
                COALESCE(SUM(CASE WHEN deleted_at IS NULL AND archived_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS archived,
                COALESCE(SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS soft_deleted
            ')
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'published' => (int) ($row->published ?? 0),
            'draft' => (int) ($row->draft ?? 0),
            'archived' => (int) ($row->archived ?? 0),
            'soft_deleted' => (int) ($row->soft_deleted ?? 0),
        ];
    }

    /**
     * @return array{total: int, active: int}
     */
    private function fetchCategoryMetrics(): array
    {
        $row = DB::table('categories')
            ->selectRaw('
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active
            ')
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'active' => (int) ($row->active ?? 0),
        ];
    }

    /**
     * @return list<object{id: int, name: string, price: int, is_published: bool, is_available: bool, archived_at: ?string, category_name: ?string, updated_at: ?string}>
     */
    private function fetchRecentProducts(bool $categoriesAvailable): array
    {
        $query = DB::table('products')
            ->whereNull('products.deleted_at')
            ->orderByDesc('products.updated_at')
            ->orderByDesc('products.id')
            ->limit(5);

        if ($categoriesAvailable) {
            $query->leftJoin('categories', 'categories.id', '=', 'products.category_id')
                ->select([
                    'products.id',
                    'products.name',
                    'products.price',
                    'products.is_published',
                    'products.is_available',
                    'products.archived_at',
                    'products.updated_at',
                    'categories.name as category_name',
                ]);
        } else {
            $query->select([
                'products.id',
                'products.name',
                'products.price',
                'products.is_published',
                'products.is_available',
                'products.archived_at',
                'products.updated_at',
                DB::raw('NULL as category_name'),
            ]);
        }

        return $query->get()->all();
    }

    /**
     * @return array{contexts: int, active_templates: int}
     */
    private function fetchWhatsAppMetrics(): array
    {
        $contexts = (int) DB::table('whatsapp_template_contexts')->count();
        $activeTemplates = (int) DB::table('whatsapp_templates')
            ->where('is_active', true)
            ->count();

        return [
            'contexts' => $contexts,
            'active_templates' => $activeTemplates,
        ];
    }
}
