<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\WhatsApp\WhatsAppCustomerInput;
use App\Services\WhatsApp\WhatsAppLinkGenerator;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class HomeController extends Controller
{
    private const FEATURED_LIMIT = 8;

    private const CATEGORY_LIMIT = 6;

    public function __invoke(
        WhatsAppLinkGenerator $whatsAppLinkGenerator,
        WhatsAppSettingsService $settingsService,
    ): View {
        $whatsappContactUrl = $this->resolveGeneralContactUrl($whatsAppLinkGenerator, $settingsService);

        $configuredName = trim((string) config('whatsapp.business_name', ''));
        $businessName = ($configuredName === '' || $configuredName === 'Laravel')
            ? 'Dapoer Malika Banyuwangi'
            : $configuredName;

        return view('pages.home', [
            'businessName' => $businessName,
            'featuredProducts' => $this->resolveFeaturedProducts($whatsAppLinkGenerator, $settingsService),
            'featuredCategories' => $this->resolveFeaturedCategories(),
            'whatsappContactUrl' => $whatsappContactUrl,
        ]);
    }

    /**
     * Load featured products using the canonical public visibility predicate
     * when catalog tables exist; otherwise return [] for the empty state.
     *
     * @return list<array<string, mixed>>
     */
    private function resolveFeaturedProducts(
        WhatsAppLinkGenerator $whatsAppLinkGenerator,
        WhatsAppSettingsService $settingsService,
    ): array {
        try {
            if (! Schema::hasTable('products') || ! Schema::hasTable('categories')) {
                return [];
            }

            $baseQuery = Product::query()->publiclyVisible();

            $featuredQuery = (clone $baseQuery)->where('is_featured', true);

            $with = Schema::hasTable('product_images') ? ['category', 'primaryImage', 'images'] : ['category'];

            $products = (clone $featuredQuery)
                ->with($with)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->limit(self::FEATURED_LIMIT)
                ->get();

            if ($products->isEmpty()) {
                $products = $baseQuery
                    ->with($with)
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->limit(self::FEATURED_LIMIT)
                    ->get();
            }

            $canInquire = $this->canGenerateInquiryLinks($settingsService);
            $failedCtaProductIds = [];

            $mapped = $products
                ->map(function (Product $product) use ($with, $canInquire, $whatsAppLinkGenerator, &$failedCtaProductIds): array {
                    $image = in_array('primaryImage', $with, true)
                        ? ($product->primaryImage ?? $product->images->first())
                        : null;

                    $imageUrl = null;
                    if ($image !== null && $image->path !== '') {
                        $imageUrl = $image->disk === 'public'
                            ? '/storage/' . ltrim($image->path, '/')
                            : Storage::disk($image->disk)->url($image->path);
                    }

                    return [
                        'id' => $product->id,
                        'name' => $product->name,
                        'category_name' => $product->category?->name,
                        'description' => Str::limit(strip_tags($product->description), 140),
                        'price_formatted' => 'Rp ' . number_format($product->price, 0, ',', '.'),
                        'availability_label' => 'Tersedia',
                        'image_url' => $imageUrl,
                        'image_alt' => $image?->alt_text ?? $product->name,
                        'image_width' => $image?->width ?? 800,
                        'image_height' => $image?->height ?? 600,
                        'detail_url' => route('products.show', $product->slug),
                        'inquiry_url' => $canInquire
                            ? $this->resolveProductInquiryUrl($whatsAppLinkGenerator, $product->id, $failedCtaProductIds)
                            : null,
                    ];
                })
                ->all();

            if ($failedCtaProductIds !== []) {
                Log::warning('Failed to generate landing WhatsApp CTA URL for one or more featured products.', [
                    'failed_count' => count($failedCtaProductIds),
                    'product_ids' => array_slice($failedCtaProductIds, 0, self::FEATURED_LIMIT),
                ]);
            }

            return $mapped;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Active categories that currently hold at least one publicly visible product,
     * each with a real cover photo taken from one of those products.
     *
     * @return list<array<string, mixed>>
     */
    private function resolveFeaturedCategories(): array
    {
        try {
            if (! Schema::hasTable('products') || ! Schema::hasTable('categories')) {
                return [];
            }

            $with = Schema::hasTable('product_images') ? ['primaryImage', 'images'] : [];

            $categories = Category::query()
                ->where('is_active', true)
                ->withCount([
                    'products as visible_products_count' => static fn ($query) => $query->publiclyVisible(),
                ])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->filter(static fn (Category $category): bool => (int) $category->visible_products_count > 0)
                ->take(self::CATEGORY_LIMIT);

            return $categories
                ->map(static function (Category $category) use ($with): array {
                    $cover = Product::query()
                        ->publiclyVisible()
                        ->where('category_id', $category->id)
                        ->with($with)
                        ->orderByDesc('is_featured')
                        ->orderByDesc('updated_at')
                        ->orderByDesc('id')
                        ->first();

                    $coverImage = $cover === null ? null : ($cover->primaryImage ?? $cover->images->first());

                    return [
                        'name' => $category->name,
                        'count' => (int) $category->visible_products_count,
                        'url' => route('catalog.index', ['category' => $category->slug]),
                        'image_url' => $cover?->resolvePrimaryImageUrl(),
                        'image_alt' => $coverImage?->alt_text ?? ($cover?->name ?? $category->name),
                        'image_width' => $coverImage?->width ?? 800,
                        'image_height' => $coverImage?->height ?? 600,
                    ];
                })
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    private function canGenerateInquiryLinks(WhatsAppSettingsService $settingsService): bool
    {
        try {
            return $settingsService->isConfigured()
                && Schema::hasTable('whatsapp_template_contexts')
                && Schema::hasTable('whatsapp_templates');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Same generator and context fallback order as the product detail page.
     *
     * @param  list<int>  $failedCtaProductIds
     */
    private function resolveProductInquiryUrl(
        WhatsAppLinkGenerator $whatsAppLinkGenerator,
        int $productId,
        array &$failedCtaProductIds,
    ): ?string {
        try {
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
            }

            return null;
        } catch (Throwable) {
            $failedCtaProductIds[] = $productId;

            return null;
        }
    }

    private function resolveGeneralContactUrl(
        WhatsAppLinkGenerator $whatsAppLinkGenerator,
        WhatsAppSettingsService $settingsService,
    ): ?string {
        if (! $settingsService->isConfigured()) {
            return null;
        }

        try {
            if (! Schema::hasTable('whatsapp_template_contexts') || ! Schema::hasTable('whatsapp_templates')) {
                return null;
            }

            $result = $whatsAppLinkGenerator->generate(
                context: 'general_contact',
                allowPending: true,
            );

            if (! $result->isSuccess) {
                Log::warning('Failed to generate general_contact WhatsApp CTA URL.', [
                    'errors' => $result->errors,
                ]);

                return null;
            }

            return $result->url;
        } catch (Throwable $exception) {
            Log::warning('Unexpected error generating general_contact WhatsApp CTA URL.', [
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
