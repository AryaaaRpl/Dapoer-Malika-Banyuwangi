<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\WhatsApp\WhatsAppLinkGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class HomeController extends Controller
{
    public function __invoke(WhatsAppLinkGenerator $whatsAppLinkGenerator): View
    {
        $whatsappContactUrl = $this->resolveGeneralContactUrl($whatsAppLinkGenerator);

        $configuredName = trim((string) config('whatsapp.business_name', ''));
        $businessName = ($configuredName === '' || $configuredName === 'Laravel')
            ? 'Dapoer Malika Banyuwangi'
            : $configuredName;

        return view('pages.home', [
            'businessName' => $businessName,
            'featuredProducts' => $this->resolveFeaturedProducts(),
            'whatsappContactUrl' => $whatsappContactUrl,
        ]);
    }

    /**
     * Load featured products using the canonical public visibility predicate
     * when catalog tables exist; otherwise return [] for the empty state.
     *
     * @return list<array<string, mixed>>
     */
    private function resolveFeaturedProducts(): array
    {
        try {
            if (! Schema::hasTable('products') || ! Schema::hasTable('categories')) {
                return [];
            }

            $baseQuery = Product::query()
                ->where('is_published', true)
                ->where('is_available', true)
                ->whereNull('archived_at')
                ->whereNull('deleted_at')
                ->whereHas('category', static fn ($q) => $q->where('is_active', true));

            $featuredQuery = (clone $baseQuery)->where('is_featured', true);

            $with = Schema::hasTable('product_images') ? ['primaryImage', 'images'] : [];

            $products = (clone $featuredQuery)
                ->with($with)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->limit(6)
                ->get();

            if ($products->isEmpty()) {
                $products = $baseQuery
                    ->with($with)
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get();
            }

            return $products
                ->map(static function (Product $product) use ($with): array {
                    $image = $with !== []
                        ? ($product->primaryImage ?? $product->images->first())
                        : null;

                    $imageUrl = null;
                    if ($image !== null && $image->path !== '') {
                        $imageUrl = $image->disk === 'public'
                            ? '/storage/' . ltrim($image->path, '/')
                            : Storage::disk($image->disk)->url($image->path);
                    }

                    return [
                        'name' => $product->name,
                        'description' => Str::limit(strip_tags($product->description), 90),
                        'price_formatted' => 'Rp ' . number_format($product->price, 0, ',', '.'),
                        'availability_label' => 'Tersedia',
                        'image_url' => $imageUrl,
                        'image_alt' => $image?->alt_text ?? $product->name,
                        'image_width' => $image?->width ?? 800,
                        'image_height' => $image?->height ?? 600,
                        'detail_url' => null,
                    ];
                })
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    private function resolveGeneralContactUrl(WhatsAppLinkGenerator $whatsAppLinkGenerator): ?string
    {
        if (empty(config('whatsapp.business_number'))) {
            return null;
        }

        try {
            if (! Schema::hasTable('whatsapp_template_contexts') || ! Schema::hasTable('whatsapp_templates')) {
                return null;
            }

            $result = $whatsAppLinkGenerator->generate('general_contact');

            return $result->isSuccess ? $result->url : null;
        } catch (Throwable) {
            return null;
        }
    }
}
