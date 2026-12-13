<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ReadyMadeBasket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * What search engines and link previews (WhatsApp, Facebook…) read in the <head> of each page.
 * Every page is drawn by React, but these tags are written by the server, so they are right
 * even for a reader that does not run JavaScript.
 *
 * - a title and a description of its own for each page, in the visitor's language
 * - one address per language: ?lang=en / ?lang=ar (the language used to live only in the session,
 *   so Google could never see the Arabic site), linked together with hreflang
 * - structured data (JSON-LD): the shop on the home page, a product with its price and stock on product pages
 * - private pages (account, checkout, admin, secret links) get "noindex" and none of the above
 */
class Seo
{
    // pages that never appear in search results (SecurityHeaders also sends the same as a header)
    public const PRIVATE = ['admin*', 'my-basket*', 'checkout*', 'profile*', 'favorites*', 'occasions*', 'orders/*', 'payment/*', 'card/*', 'gift/*', 'api/*', 'login*', 'register', 'forgot-password*'];

    // the home page as "https://site/" (with its slash), so the page and the sitemap give exactly the same address
    public static function address(string $url): string
    {
        return parse_url($url, PHP_URL_PATH) ? $url : rtrim($url, '/') . '/';
    }

    public static function isPrivate(Request $request): bool
    {
        return $request->is(...self::PRIVATE);
    }

    /** Short page names, by route name. Shown as "Name · Salla" (the home page has its own longer title). */
    public static function pageNames(): array
    {
        return [
            'shop.baskets' => __('Gift baskets'),
            'shop.products' => __('Breakfast, coffee and sweets'),
            'shop.cards' => __('Greeting cards'),
            'shop.readyMade' => __('Ready-made gifts'),
            'shop.checkout' => __('Checkout'),
            'shop.success' => __('Thank you'),
            'account.orders' => __('My Basket'),
            'account.order' => __('My Basket'),
            'account.favorites' => __('Favorites'),
            'account.occasions' => __('Occasions'),
            'account.profile' => __('Profile'),
            'login' => __('Sign in'),
            'register' => __('Create an account'),
            'password.request' => __('Forgot password?'),
            'password.code' => __('Forgot password?'),
            'password.reset' => __('Forgot password?'),
            'two-factor.login' => __('Two-step sign-in'),
        ];
    }

    private static function descriptions(): array
    {
        return [
            'home' => __('Morning gift baskets in Jordan: breakfast, coffee with something sweet, or a get-well basket, in wicker, metal or a box, with a card in your own hand.'),
            'shop.baskets' => __('Choose the basket for your gift: wicker, metal or a gift box, in every size. Then fill it and add a card in your own hand.'),
            'shop.products' => __('Fresh croissants, dates, coffee, juices and sweets to fill a morning gift basket, delivered anywhere in Jordan.'),
            'shop.cards' => __('Greeting cards for every occasion: write it in your own hand, add a voice message, or let us design it with you.'),
            'shop.readyMade' => __('Ready-made morning gift baskets: breakfast, coffee and get-well sets, priced lower than buying each piece and delivered anywhere in Jordan.'),
        ];
    }

    /**
     * Everything the <head> needs for this request.
     * $item: the product or ready-made gift of the page, when there is one.
     */
    public static function forRequest(Request $request, ?Model $item = null): array
    {
        $route = $request->route()?->getName();
        $site = __('Salla');
        $private = self::isPrivate($request);

        $seo = [
            'title' => $site . ' · ' . __('Morning gift baskets in Jordan'),
            'description' => self::descriptions()['home'],
            'image' => asset('images/photos/hero/hero-1-1-sm.webp'),
            'type' => 'website',
            'index' => ! $private,
            'json_ld' => [],
        ];

        if ($route !== 'home' && isset(self::pageNames()[$route])) {
            $seo['title'] = self::pageNames()[$route] . ' · ' . $site;
            $seo['description'] = self::descriptions()[$route] ?? $seo['description'];
        }
        if (str_starts_with((string) $route, 'admin.')) {
            $seo['title'] = __('Salla admin');   // the same words the admin pages put after their own name
        }

        if ($item instanceof Product || $item instanceof ReadyMadeBasket) {
            $seo = self::forItem($item, $seo);
        } elseif ($route === 'home') {
            $seo['json_ld'] = self::shop();
        }

        // one address per language (the other query values, like filters, are not part of the page's address)
        if ($seo['index']) {
            $here = self::address($request->url());
            // each address names itself: the plain one is the x-default, ?lang=en / ?lang=ar are the two languages
            $seo['canonical'] = $request->filled('lang') ? $here . '?lang=' . app()->getLocale() : $here;
            $seo['alternates'] = ['en' => $here . '?lang=en', 'ar' => $here . '?lang=ar', 'x-default' => $here];
        }

        return $seo;
    }

    private static function forItem(Product|ReadyMadeBasket $item, array $seo): array
    {
        $item->loadMissing('images');
        $name = $item->localized('name');
        $price = number_format((float) $item->price, 3);
        $description = trim((string) $item->localized('description'));
        $isProduct = $item instanceof Product;
        $url = $isProduct ? route('shop.product', $item->slug) : route('shop.readyMadeShow', $item->slug);
        $images = collect($item->imageUrls('full'))->take(4)->values()->all() ?: [$item->coverUrl('full')];
        $inStock = $isProduct ? ($item->is_active && $item->stock > 0) : $item->isAvailable();

        $seo['title'] = $name . ' · ' . $price . ' ' . __('JOD') . ' · ' . __('Salla');
        $seo['description'] = Str::limit($description ?: __(':name, delivered fresh with a morning gift basket anywhere in Jordan.', ['name' => $name]), 155);
        $seo['image'] = $images[0];
        $seo['type'] = 'product';
        $seo['price'] = $price;

        $listName = $isProduct ? __('Breakfast, coffee and sweets') : __('Ready-made gifts');
        $listUrl = $isProduct ? route('shop.products') : route('shop.readyMade');

        $seo['json_ld'] = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $name,
                'description' => $seo['description'],
                'image' => $images,
                'sku' => $item->slug,
                'url' => $url,
                'brand' => ['@type' => 'Brand', 'name' => __('Salla')],
                'offers' => [
                    '@type' => 'Offer',
                    'url' => $url,
                    'price' => $price,
                    'priceCurrency' => 'JOD',
                    'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    'itemCondition' => 'https://schema.org/NewCondition',
                    'areaServed' => ['@type' => 'Country', 'name' => 'Jordan'],
                    'seller' => ['@type' => 'Organization', 'name' => __('Salla')],
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => __('Salla'), 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $listName, 'item' => $listUrl],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $name, 'item' => $url],
                ],
            ],
        ];

        return $seo;
    }

    // the home page: who the shop is (name, logo, country) and the site itself
    private static function shop(): array
    {
        return [
            [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => __('Salla'),
                'alternateName' => app()->getLocale() === 'ar' ? 'Salla' : 'سلة',
                'url' => route('home'),
                'logo' => asset('icon-512.png'),
                'areaServed' => ['@type' => 'Country', 'name' => 'Jordan'],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => __('Salla'),
                'url' => route('home'),
                'inLanguage' => app()->getLocale() === 'ar' ? 'ar-JO' : 'en',
            ],
        ];
    }
}
