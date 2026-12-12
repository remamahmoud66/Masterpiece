<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Support\Seo;
use Illuminate\Http\Response;

/**
 * What search engines read: robots.txt (what they may visit) and sitemap.xml (every public page).
 * Private pages — the account, checkout, admin, and the secret QR-card / recipient links — are never listed,
 * and SecurityHeaders also sends "noindex" on them in case a link leaks.
 */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /my-basket',
            'Disallow: /checkout',
            'Disallow: /profile',
            'Disallow: /favorites',
            'Disallow: /occasions',
            'Disallow: /orders/',
            'Disallow: /payment/',
            'Disallow: /card/',
            'Disallow: /gift/',
            'Disallow: /api/',
            'Disallow: /language/',   // only switches the language and goes back: each language has its own ?lang= address
            '',
            'Sitemap: ' . url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $urls = collect([
            [route('home'), '1.0', 'daily'],
            [route('shop.baskets'), '0.9', 'weekly'],
            [route('shop.products'), '0.9', 'daily'],
            [route('shop.readyMade'), '0.9', 'weekly'],
            [route('shop.cards'), '0.7', 'monthly'],
        ]);

        Product::where('is_active', true)->get(['slug', 'updated_at'])
            ->each(fn ($p) => $urls->push([route('shop.product', $p->slug), '0.8', 'weekly', $p->updated_at]));
        ReadyMadeBasket::where('is_active', true)->get(['slug', 'updated_at'])
            ->each(fn ($r) => $urls->push([route('shop.readyMadeShow', $r->slug), '0.8', 'weekly', $r->updated_at]));

        // every page twice, once per language (?lang=en / ?lang=ar), each naming the other (hreflang):
        // the same addresses the pages give as canonical (App\Support\Seo)
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($urls as $u) {
            $u[0] = Seo::address($u[0]);
            $alternates = '';
            foreach (['en', 'ar'] as $lang) {
                $alternates .= '<xhtml:link rel="alternate" hreflang="' . $lang . '" href="' . e($u[0] . '?lang=' . $lang) . '"/>';
            }
            $alternates .= '<xhtml:link rel="alternate" hreflang="x-default" href="' . e($u[0]) . '"/>';

            foreach (['en', 'ar'] as $lang) {
                $xml .= '  <url><loc>' . e($u[0] . '?lang=' . $lang) . '</loc>' . $alternates
                    . (isset($u[3]) && $u[3] ? '<lastmod>' . $u[3]->toDateString() . '</lastmod>' : '')
                    . '<changefreq>' . $u[2] . '</changefreq><priority>' . $u[1] . '</priority></url>' . "\n";
            }
        }
        $xml .= '</urlset>' . "\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
