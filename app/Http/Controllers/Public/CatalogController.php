<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\WhatsApp\WhatsAppCustomerInput;
use App\Services\WhatsApp\WhatsAppLinkGenerator;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $selectedCategorySlug = trim((string) $request->query('category', ''));
        $searchQuery = Str::limit(trim((string) $request->query('q', '')), 100, '');

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $activeCategory = $selectedCategorySlug !== ''
            ? $categories->firstWhere('slug', $selectedCategorySlug)
            : null;

        $productsQuery = Product::query()
            ->publiclyVisible()
            ->with(['category', 'primaryImage', 'images'])
            ->orderByDesc('is_featured')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if ($selectedCategorySlug !== '') {
            if ($activeCategory !== null) {
                $productsQuery->where('category_id', $activeCategory->id);
            } else {
                // Unknown or inactive category slug yields an empty result without leaking hidden categories.
                $productsQuery->whereRaw('1 = 0');
            }
        }

        if ($searchQuery !== '') {
            $escaped = addcslashes($searchQuery, '%_\\');
            $productsQuery->where(static function (Builder $query) use ($escaped): void {
                $query->where('name', 'like', "%{$escaped}%")
                    ->orWhere('description', 'like', "%{$escaped}%");
            });
        }

        $products = $productsQuery->paginate(12)->withQueryString();

        return view('pages.public.catalog', [
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'selectedCategorySlug' => $selectedCategorySlug,
            'searchQuery' => $searchQuery,
            'products' => $products,
        ]);
    }

    public function show(
        string $slug,
        WhatsAppLinkGenerator $whatsAppLinkGenerator,
        WhatsAppSettingsService $settingsService,
    ): View {
        $product = Product::query()
            ->publiclyVisible()
            ->with(['category', 'primaryImage', 'images'])
            ->where('slug', $slug)
            ->firstOrFail();

        $images = $product->images
            ->sortByDesc('is_primary')
            ->values()
            ->map(static function (ProductImage $image) use ($product): array {
                $url = $image->disk === 'public'
                    ? '/storage/' . ltrim($image->path, '/')
                    : Storage::disk($image->disk)->url($image->path);

                return [
                    'id' => $image->id,
                    'url' => $url,
                    'alt' => $image->alt_text ?? $product->name,
                    'width' => $image->width ?? 800,
                    'height' => $image->height ?? 600,
                    'is_primary' => $image->is_primary,
                ];
            })
            ->all();

        $relatedProducts = Product::query()
            ->publiclyVisible()
            ->with(['category', 'primaryImage', 'images'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->orderByDesc('is_featured')
            ->orderByDesc('updated_at')
            ->limit(3)
            ->get();

        $inquiryUrl = $this->resolveInquiryUrl($whatsAppLinkGenerator, $settingsService, $product->id);

        return view('pages.public.product-detail', [
            'product' => $product,
            'images' => $images,
            'relatedProducts' => $relatedProducts,
            'inquiryUrl' => $inquiryUrl,
            'whatsappConfigured' => $settingsService->isConfigured(),
        ]);
    }

    private function resolveInquiryUrl(
        WhatsAppLinkGenerator $whatsAppLinkGenerator,
        WhatsAppSettingsService $settingsService,
        int $productId,
    ): ?string {
        if (! $settingsService->isConfigured()) {
            return null;
        }

        try {
            if (! Schema::hasTable('whatsapp_template_contexts') || ! Schema::hasTable('whatsapp_templates')) {
                return null;
            }

            $attemptErrors = [];
            foreach (['product_inquiry', 'availability_inquiry'] as $context) {
                $result = $whatsAppLinkGenerator->generate(
                    context: $context,
                    input: new WhatsAppCustomerInput(productId: $productId),
                    allowPending: true,
                    allowConditional: true,
                );

                if ($result->isSuccess && $result->url !== null) {
                    return $result->url;
                }

                $attemptErrors[$context] = $result->errors;
            }

            Log::warning('Failed to generate product inquiry WhatsApp CTA URL.', [
                'product_id' => $productId,
                'errors' => $attemptErrors,
            ]);

            return null;
        } catch (Throwable $exception) {
            Log::warning('Unexpected error generating product inquiry WhatsApp CTA URL.', [
                'product_id' => $productId,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
