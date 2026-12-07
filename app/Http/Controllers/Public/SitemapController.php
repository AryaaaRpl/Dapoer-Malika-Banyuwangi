<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $lastMod = now()->toAtomString();
        $urls = [
            [
                'loc' => route('home'),
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ],
            [
                'loc' => route('catalog.index'),
                'changefreq' => 'daily',
                'priority' => '0.9',
            ],
        ];

        try {
            if (Schema::hasTable('products') && Schema::hasTable('categories')) {
                $slugs = Product::query()
                    ->publiclyVisible()
                    ->orderBy('id')
                    ->pluck('slug');

                foreach ($slugs as $slug) {
                    $urls[] = [
                        'loc' => route('products.show', $slug),
                        'changefreq' => 'weekly',
                        'priority' => '0.8',
                    ];
                }
            }
        } catch (Throwable) {
            // Fall back to static routes if database is unavailable.
        }

        $entries = array_map(static function (array $entry) use ($lastMod): string {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');

            return <<<XML
    <url>
        <loc>{$loc}</loc>
        <lastmod>{$lastMod}</lastmod>
        <changefreq>{$entry['changefreq']}</changefreq>
        <priority>{$entry['priority']}</priority>
    </url>
XML;
        }, $urls);

        $body = implode("\n", $entries);
        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
{$body}
</urlset>
XML;

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
