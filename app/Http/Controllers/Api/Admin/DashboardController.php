<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Basket;
use App\Models\BasketType;
use App\Models\CardCategory;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderCard;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use App\Services\CardDesignerService;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

/**
 * All dashboard numbers come from the real tables, with Eloquent + collections.
 * Every number is compared with the period before it (e.g. last 30 days vs the 30 before).
 */
class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        $days = in_array((int) $request->query('days'), [7, 30, 90], true) ? (int) $request->query('days') : 30;

        $from = today()->subDays($days - 1);
        $prevFrom = $from->copy()->subDays($days);

        $orders = Order::where('created_at', '>=', $from)->get();
        $previous = Order::whereBetween('created_at', [$prevFrom, $from])->get();

        // a sale: not cancelled, and a card order only once its money arrived (an unpaid one may still be released)
        $sale = fn ($o) => $o->status !== 'cancelled' && ($o->payment_method !== 'card' || $o->payment_status === 'paid');
        $valid = $orders->filter($sale);
        $prevValid = $previous->filter($sale);

        $revenue = (float) $valid->sum('total');
        $prevRevenue = (float) $prevValid->sum('total');

        // Revenue per day, including days with no orders.
        $byDay = $valid->groupBy(fn ($o) => $o->created_at->toDateString());
        $trend = collect(CarbonPeriod::create($from, today()))->map(fn ($day) => [
            'date' => $day->toDateString(),
            'revenue' => round((float) ($byDay[$day->toDateString()] ?? collect())->sum('total'), 3),
            'orders' => ($byDay[$day->toDateString()] ?? collect())->count(),
        ])->values();

        $itemRows = OrderItem::with('product')->whereIn('order_id', $valid->pluck('id'))->get();
        $topProducts = $itemRows->groupBy('product_id')->map(fn ($rows) => [
            'name' => $rows->first()->product?->localized('name') ?? $rows->first()->product_name,
            'quantity' => (int) $rows->sum('quantity'),
            'revenue' => round((float) $rows->sum('line_total'), 3),
        ])->sortByDesc('quantity')->take(5)->values();

        $valid->load('basket', 'readyMadeBasket');
        // a built basket counts under its basket, a ready-made package under its own name
        $topBaskets = $valid->groupBy(fn ($o) => $o->basket_id ? 'b' . $o->basket_id : 'r' . $o->ready_made_basket_id)->map(fn ($rows) => [
            'name' => ($rows->first()->basket ?? $rows->first()->readyMadeBasket)?->localized('name') ?? $rows->first()->basket_name,
            'orders' => $rows->count(),
        ])->sortByDesc('orders')->take(5)->values();

        $readyMadeShare = $valid->count() ? round($valid->whereNotNull('ready_made_basket_id')->count() / $valid->count() * 100) : 0;

        $cardsWithDelivery = OrderCard::whereHas('order', fn ($q) => $q->where('status', 'delivered')->where('created_at', '>=', $from))->get();
        $qrOpenRate = $cardsWithDelivery->count() ? round($cardsWithDelivery->whereNotNull('opened_at')->count() / $cardsWithDelivery->count() * 100) : 0;

        return response()->json([
            'days' => $days,
            'kpis' => [
                'revenue' => $this->kpi($revenue, $prevRevenue),
                'orders' => $this->kpi($valid->count(), $prevValid->count()),
                'average' => $this->kpi($valid->count() ? $revenue / $valid->count() : 0, $prevValid->count() ? $prevRevenue / $prevValid->count() : 0),
                'customers' => $this->kpi(
                    User::where('role', 'customer')->where('created_at', '>=', $from)->count(),
                    User::where('role', 'customer')->whereBetween('created_at', [$prevFrom, $from])->count()
                ),
            ],
            'totals' => [
                'customers' => User::where('role', 'customer')->count(),
                'products' => Product::where('is_active', true)->count(),
                'baskets' => Basket::where('is_active', true)->count(),
                'cancel_rate' => $orders->count() ? round($orders->where('status', 'cancelled')->count() / $orders->count() * 100) : 0,
                'ready_made_share' => $readyMadeShare,
                'qr_open_rate' => $qrOpenRate,
                'card_payment_share' => $valid->count() ? round($valid->where('payment_method', 'card')->count() / $valid->count() * 100) : 0,
            ],
            'trend' => $trend,
            'statuses' => collect(Order::STATUSES)->mapWithKeys(fn ($s) => [$s => $orders->where('status', $s)->count()]),
            'top_products' => $topProducts,
            'top_baskets' => $topBaskets,
            'cities' => $valid->groupBy('city')->map->count()->sortDesc()->take(6),
            'recent' => Order::with('user')->latest()->take(8)->get()->map(fn ($o) => [
                'id' => $o->id,
                'reference' => $o->reference,
                'customer' => $o->user->name,
                'total' => (float) $o->total,
                'status' => $o->status,
                'delivery_date' => $o->delivery_date?->toDateString(),
                'created_at' => $o->created_at->diffForHumans(),
            ]),
        ]);
    }

    /**
     * The lists the admin forms choose from (React admin): categories, basket types, baskets, products,
     * card occasions, illustrations, layouts, recipients and order statuses. One call when the admin opens.
     */
    public function options()
    {
        $pairs = fn ($rows) => $rows->map(fn ($r) => ['value' => $r->id, 'label' => $r->localized('name')])->values();

        return response()->json([
            'statuses' => Order::STATUSES,
            'categories' => $pairs(Category::orderBy('sort_order')->get()),
            'types' => $pairs(BasketType::orderBy('sort_order')->get()),
            'card_categories' => $pairs(CardCategory::orderBy('sort_order')->get()),
            'baskets' => Basket::orderBy('name')->get(['id', 'name', 'min_items', 'max_items'])
                ->map(fn ($b) => ['value' => $b->id, 'label' => $b->name . ' (' . $b->min_items . '–' . $b->max_items . ')']),
            'products' => Product::orderBy('name')->get(['id', 'name', 'price'])
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'price' => (float) $p->price]),
            'motifs' => array_values(array_diff(CardDesignerService::MOTIFS, ['moon'])),
            'layouts' => CardDesignerService::LAYOUTS,
            'recipients' => collect(ReadyMadeBasket::RECIPIENTS)->map(fn ($r) => ['value' => $r, 'label' => __('gift_for.' . $r)]),
        ]);
    }

    // Header bell: things the team should act on now (already in the admin's language).
    public function notifications()
    {
        $items = [];

        $pending = Order::where('status', 'pending')->count();
        if ($pending) {
            $items[] = ['type' => 'order', 'text' => trans_choice(':count new order waiting for confirmation|:count new orders waiting for confirmation', $pending), 'url' => route('admin.orders') . '?status=pending'];
        }

        $tomorrow = Order::whereIn('status', ['confirmed', 'preparing'])->whereDate('delivery_date', today()->addDay())->count();
        if ($tomorrow) {
            $items[] = ['type' => 'delivery', 'text' => trans_choice(':count gift to deliver tomorrow|:count gifts to deliver tomorrow', $tomorrow), 'url' => route('admin.insights')];
        }

        $low = Product::where('is_active', true)->where('stock', '<=', 5)->count();
        if ($low) {
            $items[] = ['type' => 'stock', 'text' => trans_choice(':count product running low on stock|:count products running low on stock', $low), 'url' => route('admin.products') . '?stock=low'];
        }

        return response()->json(['data' => $items]);
    }

    private function kpi(float $now, float $before): array
    {
        $change = $before > 0 ? round(($now - $before) / $before * 100, 1) : null;

        return ['value' => round($now, 3), 'previous' => round($before, 3), 'change' => $change];
    }
}
