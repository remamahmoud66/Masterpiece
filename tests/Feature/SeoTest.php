<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ReadyMadeBasket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Search engines and link previews (QA L): each page has its own title and description, each language
 * has its own address, products carry their price in structured data, private pages stay out.
 */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    /** the JSON-LD blocks of a page, decoded */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script data-seo type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);

        return array_map(fn ($json) => json_decode($json, true), $m[1]);
    }

    public function test_each_page_has_its_own_title_and_description(): void
    {
        $home = $this->get('/?lang=en')->getContent();
        $readyMade = $this->get('/ready-made?lang=en')->getContent();

        $this->assertStringContainsString('<title data-seo>Salla · Morning gift baskets in Jordan</title>', $home);
        $this->assertStringContainsString('<title data-seo>Ready-made gifts · Salla</title>', $readyMade);
        $this->assertStringContainsString('Ready-made morning gift baskets: breakfast, coffee and get-well sets', $readyMade);
    }

    public function test_the_arabic_site_has_its_own_address(): void
    {
        app()->setLocale('en');   // like a search engine: no session, the address alone decides
        $page = $this->get('/ready-made?lang=ar')->assertOk()->getContent();

        $this->assertStringContainsString('<html lang="ar" dir="rtl">', $page);
        $this->assertStringContainsString('<title data-seo>هدايا جاهزة · سلة</title>', $page);
        $this->assertStringContainsString('rel="canonical" href="' . url('/ready-made') . '?lang=ar"', $page);
        foreach (['en' => '?lang=en', 'ar' => '?lang=ar', 'x-default' => ''] as $lang => $query) {
            $this->assertStringContainsString('hreflang="' . $lang . '" href="' . url('/ready-made') . $query . '"', $page);
        }
    }

    public function test_the_plain_address_names_itself_as_the_page(): void
    {
        // the plain address is the x-default; pointing it at ?lang=en would send search engines to another hreflang page
        $page = $this->get('/ready-made')->assertOk()->getContent();

        $this->assertStringContainsString('rel="canonical" href="' . url('/ready-made') . '"', $page);
    }

    public function test_the_api_answers_in_the_language_of_the_page(): void
    {
        $product = Product::where('is_active', true)->whereNotNull('name_ar')->first();

        $this->getJson('/api/pages/products/' . $product->slug, ['X-Locale' => 'ar'])->assertJsonPath('product.name', $product->name_ar);
        $this->getJson('/api/pages/products/' . $product->slug, ['X-Locale' => 'en'])->assertJsonPath('product.name', $product->name);
    }

    public function test_switching_language_does_not_come_back_to_the_old_one(): void
    {
        $this->get('/products?lang=ar&category=breakfast');

        $this->from(url('/products?lang=ar&category=breakfast'))->get('/language/en')
            ->assertRedirect(url('/products?category=breakfast'));
    }

    public function test_a_product_page_carries_its_name_price_and_stock_for_search(): void
    {
        $product = Product::where('is_active', true)->where('stock', '>', 0)->first();
        $page = $this->get('/products/' . $product->slug . '?lang=en')->assertOk()->getContent();

        $this->assertStringContainsString('<title data-seo>' . e($product->name), $page);
        $this->assertStringContainsString('property="og:type" content="product"', $page);
        $this->assertStringContainsString('property="product:price:amount" content="' . number_format((float) $product->price, 3) . '"', $page);

        [$item, $crumbs] = $this->jsonLd($page);
        $this->assertSame('Product', $item['@type']);
        $this->assertSame($product->name, $item['name']);
        $this->assertSame(number_format((float) $product->price, 3), $item['offers']['price']);
        $this->assertSame('JOD', $item['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $item['offers']['availability']);
        $this->assertStringStartsWith('http', $item['image'][0]);
        $this->assertSame('BreadcrumbList', $crumbs['@type']);
    }

    public function test_an_unavailable_ready_made_gift_says_out_of_stock(): void
    {
        $gift = ReadyMadeBasket::where('is_active', true)->first();
        $gift->update(['stock' => 0]);   // no package left on the shelf

        [$item] = $this->jsonLd($this->get('/ready-made/' . $gift->slug)->getContent());
        $this->assertSame('https://schema.org/OutOfStock', $item['offers']['availability']);
    }

    public function test_the_home_page_names_the_shop(): void
    {
        $types = array_column($this->jsonLd($this->get('/')->getContent()), '@type');

        $this->assertSame(['Organization', 'WebSite'], $types);
    }

    public function test_private_pages_are_kept_out_of_search(): void
    {
        foreach (['/login', '/register', '/forgot-password'] as $path) {
            $page = $this->get($path);
            $page->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            $this->assertStringContainsString('<meta data-seo name="robots" content="noindex, nofollow">', $page->getContent());
            $this->assertStringNotContainsString('rel="canonical"', $page->getContent());
        }
    }

    public function test_the_sitemap_lists_every_page_in_both_languages(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $doc = new \DOMDocument;
        $this->assertTrue($doc->loadXML($xml));

        $product = Product::where('is_active', true)->first();
        $this->assertStringContainsString('<loc>' . route('shop.product', $product->slug) . '?lang=ar</loc>', $xml);
        $this->assertStringContainsString('<loc>' . url('/') . '/?lang=en</loc>', $xml);
        $this->assertStringContainsString('hreflang="x-default"', $xml);
    }

    public function test_robots_keeps_private_parts_out_but_lets_noindex_pages_be_read(): void
    {
        $robots = $this->get('/robots.txt')->getContent();

        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /language/', $robots);
        $this->assertStringNotContainsString('Disallow: /login', $robots);   // its noindex must be readable
    }

    public function test_the_icons_are_real_files(): void
    {
        foreach (['favicon.ico', 'favicon.svg', 'apple-touch-icon.png', 'favicon-48.png', 'icon-512.png'] as $file) {
            $this->assertGreaterThan(400, filesize(public_path($file)), $file);
        }
        $this->assertStringContainsString('href="' . asset('favicon.ico') . '"', $this->get('/')->getContent());
    }
}
