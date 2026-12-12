<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderService;
use App\Services\StripeService;
use Illuminate\Console\Command;

/**
 * A card order takes the stock the moment it is placed. If the customer leaves the payment page and never pays,
 * that stock would stay held forever. Every quarter of an hour (routes/console.php) this looks at card orders
 * still unpaid after the grace period: it asks Stripe once more (a payment may have landed without the webhook),
 * and if there is still no payment it cancels the order — which puts the stock back.
 *   php artisan salla:release-unpaid          (real run)
 *   php artisan salla:release-unpaid --dry    (only list what would be released)
 */
class ReleaseUnpaidOrders extends Command
{
    protected $signature = 'salla:release-unpaid {--minutes=120 : How long a card payment may take} {--dry : List without changing anything}';

    protected $description = 'Cancel card orders that were never paid and put their stock back';

    public function handle(OrderService $orders, StripeService $stripe): int
    {
        $released = 0;

        Order::where('payment_method', 'card')
            ->whereIn('payment_status', ['pending', 'failed'])
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subMinutes((int) $this->option('minutes')))
            ->orderBy('id')
            ->each(function (Order $order) use ($orders, $stripe, &$released) {
                $stripe->reconcile($order);          // paid after all? then it is kept
                if ($order->fresh()->payment_status === 'paid') {
                    return;
                }
                $this->line("{$order->reference}  " . $order->created_at->diffForHumans());
                if (! $this->option('dry')) {
                    // cancel() marks the payment failed itself — unless Stripe paid in the meantime, then it stays
                    // paid and the team sees "refund due".
                    try {
                        $orders->cancel($order);
                    } catch (\Throwable $e) {
                        report($e);   // Stripe could not be reached: it is tried again on the next run
                        $this->warn("{$order->reference}  skipped: " . $e->getMessage());

                        return;
                    }
                }
                $released++;
            });

        $this->info(($this->option('dry') ? 'Would release ' : 'Released ') . $released . ' unpaid order(s).');

        return self::SUCCESS;
    }
}
