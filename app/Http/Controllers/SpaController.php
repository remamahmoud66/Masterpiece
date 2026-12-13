<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Support\FirstData;
use App\Support\Seo;
use Illuminate\Http\Request;

/**
 * Every page of the site is drawn by React (resources/react). Laravel sends the same shell page
 * (resources/views/spa.blade.php); React Router reads the address and draws the page, and the page
 * asks the JSON API (routes/api.php) for its data.
 *
 * Laravel still checks what it can before sending the shell, so the browser gets a true answer:
 * the route middleware checks the login (auth) and the admin role (admin), and the methods below
 * give a real 404 for a product, a gift or an order that does not exist.
 */
class SpaController extends Controller
{
    // Most pages: nothing to check. The list pages also carry their first data (App\Support\FirstData).
    public function __invoke(Request $request)
    {
        return view('spa', ['preload' => FirstData::for($request)]);
    }

    // /products/{slug}: only a product that is in the shop
    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);

        return view('spa', ['seo' => Seo::forRequest(request(), $product)]);   // its name, price and photo for search and link previews
    }

    // /ready-made/{slug}: only a ready-made gift that is published
    public function readyMade(ReadyMadeBasket $readyMade)
    {
        abort_unless($readyMade->is_active, 404);

        return view('spa', ['seo' => Seo::forRequest(request(), $readyMade)]);
    }

    // /my-basket/{reference} and the thank-you page: only the customer's own order
    public function order(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return view('spa');
    }
}
