<?php

namespace App\Support;

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\PageController;
use Illuminate\Http\Request;

/**
 * The first public data a list page asks for, written into the page itself (window.SALLA.preload).
 * The page then draws complete on its first paint: nothing jumps when the data arrives,
 * and the browser finds the first photos at once. Keys are the exact addresses React asks for.
 * Only shop data that is the same for everyone: never a visitor's cart, account or orders.
 */
class FirstData
{
    public static function for(Request $request): array
    {
        $pages = app(PageController::class);
        $catalog = app(CatalogController::class);

        return match ($request->route()?->getName()) {
            'shop.baskets' => [
                '/api/pages/baskets' => $pages->baskets()->getData(true),
                '/api/baskets?sort=price' => $catalog->baskets(self::ask('/api/baskets', ['sort' => 'price']))->getData(true),
            ],
            'shop.products' => self::products($request, $pages, $catalog),
            'shop.readyMade' => ['/api/pages/ready-made' => $pages->readyMade()->getData(true)],
            default => [],
        };
    }

    // /products and /products?category=coffee (the category is kept in the address)
    private static function products(Request $request, PageController $pages, CatalogController $catalog): array
    {
        $category = (string) $request->query('category', '');
        if ($category !== '' && ! preg_match('/^[a-z0-9-]{1,40}$/', $category)) {
            return [];   // an odd address: let the page ask the API as usual
        }
        $query = $category === '' ? [] : ['category' => $category];

        return [
            '/api/pages/products' => $pages->products()->getData(true),
            '/api/products?' . http_build_query($query) => $catalog->products(self::ask('/api/products', $query))->getData(true),
        ];
    }

    // The first photo of the page's list (the biggest thing on a phone screen), so the browser can fetch it with the page.
    public static function firstPhoto(array $preload): ?string
    {
        foreach ($preload as $data) {
            $first = ($data['data'] ?? $data['sets'] ?? [])[0] ?? null;
            if ($first) {
                return $first['images'][0] ?? $first['image'] ?? null;
            }
        }

        return null;
    }

    private static function ask(string $path, array $query): Request
    {
        return Request::create($path, 'GET', $query);
    }
}
