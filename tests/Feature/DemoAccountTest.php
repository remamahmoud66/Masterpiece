<?php

namespace Tests\Feature;

use App\Mail\OccasionReminderMail;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** The full demo account (php artisan db:seed --class=DemoAccountSeeder). */
class DemoAccountTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_it_has_orders_that_add_up_cards_that_open_and_occasions_and_sends_nothing(): void
    {
        Mail::fake();
        $this->seed(DemoAccountSeeder::class);
        $this->seed(DemoAccountSeeder::class);   // a second time changes nothing

        $user = User::where('email', 'demo@salla.jo')->sole();
        $orders = $user->orders()->with('items', 'card', 'basket')->get();
        $this->assertCount(24, $orders);
        $this->assertCount(14, $user->occasions);

        foreach ($orders as $order) {
            $sum = $order->basket_price + $order->products_total + $order->card_price + $order->delivery_fee;
            $this->assertEqualsWithDelta($sum, (float) $order->total, 0.001, $order->reference);
            $this->assertEqualsWithDelta($order->products_total, $order->items->sum('line_total'), 0.001);
            $this->assertTrue($order->isPackage() || $order->items->sum('quantity') <= $order->basket->max_items);
            $this->getJson('/api/pages/card/' . $order->card->qr_token)->assertStatus($order->status === 'cancelled' ? 404 : 200);
        }

        $this->artisan('salla:remind-occasions')->assertSuccessful();
        Mail::assertNotSent(OccasionReminderMail::class, fn ($mail) => $mail->hasTo('demo@salla.jo'));
    }
}
