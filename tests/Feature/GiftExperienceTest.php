<?php

namespace Tests\Feature;

use App\Mail\GiftThanksMail;
use App\Mail\OccasionReminderMail;
use App\Mail\PackedPhotoMail;
use App\Mail\RecipientChoseMail;
use App\Models\Basket;
use App\Models\CardDesign;
use App\Models\Occasion;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use App\Services\CardDesignerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The "gift experience": ready-made pages, voice message, the recipient's thank-you,
 * "let them choose" delivery, the photo before it leaves, and the occasions calendar.
 */
class GiftExperienceTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function customer(): User
    {
        return User::where('email', 'customer@salla.jo')->first();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@salla.jo')->first();
    }

    /** A real tiny PNG (the GD extension is not needed). */
    private function photo(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'png');
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));

        return new UploadedFile($path, 'wrapped.png', 'image/png', null, true);
    }

    /** Fill a small gift with a card, as the customer. */
    private function buildGift(): void
    {
        $this->actingAs($this->customer());
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')])->assertOk();
        $this->putJson('/api/cart/items/' . Product::where('slug', 'butter-croissant-duo')->value('id'), ['quantity' => 4])->assertOk();
        $this->postJson('/api/cart/card', ['source' => 'template', 'card_design_id' => CardDesign::value('id'), 'message' => 'For you'])->assertOk();
    }

    // ---------- ready-made ----------

    public function test_ready_made_list_and_detail_pages_show_whats_inside(): void
    {
        $set = ReadyMadeBasket::where('is_active', true)->first();

        // the pages are React: they read the gifts from the API
        $this->get('/ready-made/' . $set->slug)->assertOk()->assertSee('<div id="root"></div>', false);
        $this->getJson('/api/pages/ready-made')->assertOk()->assertSee($set->name);
        $names = collect($this->getJson('/api/pages/ready-made/' . $set->slug)->assertOk()->json('set.items'))->pluck('name');
        foreach ($set->contents as $line) {
            $this->assertContains($line['name'], $names);
        }
    }

    public function test_a_hidden_ready_made_basket_has_no_page(): void
    {
        $set = ReadyMadeBasket::first();
        $set->update(['is_active' => false]);

        $this->get('/ready-made/' . $set->slug)->assertNotFound();
    }

    // ---------- card drawings ----------

    public function test_a_named_object_is_drawn_not_written(): void
    {
        $designer = app(CardDesignerService::class);   // no AI key in tests: the rules decide
        $this->assertSame('plane', $designer->design('بطاقة عليها طيارة الأحلام', null)['motif']);
        $this->assertSame('car', $designer->design('a card with a new car for dad', null)['motif']);
        $this->assertSame('graduation', $designer->design('كرت تخرج لأختي', null)['motif']);
    }

    // ---------- voice message ----------

    public function test_the_voice_message_needs_a_card_first(): void
    {
        Storage::fake('public');
        $this->actingAs($this->customer());
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')]);

        $this->post('/api/cart/voice', ['voice' => UploadedFile::fake()->create('voice.webm', 40, 'audio/webm')], ['Accept' => 'application/json'])
            ->assertStatus(422);
    }

    public function test_the_voice_message_goes_with_the_order(): void
    {
        Storage::fake('public');
        $this->buildGift();

        $this->post('/api/cart/voice', ['voice' => UploadedFile::fake()->create('voice.webm', 40, 'audio/webm')], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('card.source', 'template');

        $reference = $this->postJson('/api/orders', [
            'recipient_name' => 'Huda', 'recipient_phone' => '0795551234', 'city' => 'Amman', 'area' => 'Abdoun',
            'street' => 'Main', 'building' => '4', 'delivery_date' => today()->addDays(2)->toDateString(), 'payment_method' => 'cash',
        ])->assertCreated()->json('data.reference');

        $card = Order::where('reference', $reference)->first()->card;
        $this->assertNotNull($card->voice_path);
        $this->assertStringStartsWith('cards/voice-', $card->voice_path);   // moved out of the temp folder
        Storage::disk('public')->assertExists($card->voice_path);
    }

    // ---------- the recipient says thank you ----------

    public function test_the_recipient_replies_and_the_sender_gets_an_email(): void
    {
        Mail::fake();
        $card = Order::whereHas('card', fn ($q) => $q->whereNull('replied_at'))->where('status', '!=', 'cancelled')->first()->card;

        $this->postJson('/api/card/' . $card->qr_token . '/thanks', ['reply_name' => 'Huda', 'reply_message' => 'I love it, thank you!'])
            ->assertOk();

        $this->assertSame('I love it, thank you!', $card->fresh()->reply_message);
        Mail::assertSent(GiftThanksMail::class, fn ($mail) => $mail->hasTo($card->order->user->email));
    }

    public function test_a_wrong_card_token_cannot_reply(): void
    {
        $this->postJson('/api/card/not-a-real-token/thanks', ['reply_message' => 'hello there'])->assertNotFound();
    }

    // ---------- "let them choose" ----------

    public function test_let_them_choose_order_then_the_recipient_picks_address_and_day(): void
    {
        Mail::fake();
        $this->buildGift();

        $reference = $this->postJson('/api/orders', [
            'delivery_mode' => 'recipient', 'recipient_name' => 'Huda', 'recipient_phone' => '0795551234', 'payment_method' => 'cash',
        ])->assertCreated()->json('data.reference');

        $order = Order::where('reference', $reference)->first();
        $this->assertTrue($order->awaitingRecipient());
        $this->assertNull($order->city);

        // the admin cannot prepare it before the recipient chooses
        $this->actingAs($this->admin());
        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'confirmed'])->assertOk();
        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'preparing'])->assertStatus(422);

        // the recipient (no login) opens the private link and chooses
        auth()->forgetGuards();
        $this->get('/gift/' . $order->recipient_token)->assertOk()->assertDontSee((string) $order->total);
        $this->postJson('/api/gift/' . $order->recipient_token . '/address', [
            'city' => 'Irbid', 'area' => 'University St', 'street' => 'Main', 'building' => '9',
            'delivery_date' => today()->addDays(3)->toDateString(),
        ])->assertOk();

        $order->refresh();
        $this->assertFalse($order->awaitingRecipient());
        $this->assertSame('Irbid', $order->city);
        Mail::assertSent(RecipientChoseMail::class);
    }

    public function test_the_recipient_link_opens_on_a_phone_and_the_whatsapp_text_has_no_broken_emoji(): void
    {
        Mail::fake();
        config(['salla.public_url' => 'http://10.0.0.5:8000']);
        $this->buildGift();

        $reference = $this->postJson('/api/orders', [
            'delivery_mode' => 'recipient', 'recipient_name' => 'Huda', 'recipient_phone' => '0795551234', 'payment_method' => 'cash',
        ])->assertCreated()->json('data.reference');
        $order = Order::where('reference', $reference)->first();

        // the link uses the address a phone can reach, never 127.0.0.1
        $this->assertSame('http://10.0.0.5:8000/gift/' . $order->recipient_token, $order->recipientUrl());

        // the WhatsApp message goes to 9627..., carries that link, and has no 4-byte emoji (WhatsApp shows them as "?")
        $wa = $order->recipientWhatsappUrl();
        $this->assertStringStartsWith('https://wa.me/962795551234?text=', $wa);
        $text = rawurldecode(substr($wa, strpos($wa, '=') + 1));
        $this->assertStringContainsString($order->recipientUrl(), $text);
        $this->assertDoesNotMatchRegularExpression('/[\x{10000}-\x{10FFFF}]/u', $text);
    }

    public function test_the_normal_address_is_still_required_when_the_sender_writes_it(): void
    {
        $this->buildGift();
        $this->postJson('/api/orders', ['recipient_name' => 'Huda', 'recipient_phone' => '0795551234', 'payment_method' => 'cash'])
            ->assertStatus(422)->assertJsonValidationErrors(['city', 'area', 'street', 'building', 'delivery_date']);
    }

    // ---------- photo before it leaves ----------

    public function test_admin_uploads_the_wrapped_photo_and_the_customer_is_emailed(): void
    {
        Storage::fake('public');
        Mail::fake();
        $order = Order::where('status', 'confirmed')->first() ?? Order::first();

        $this->actingAs($this->admin())
            ->post("/api/admin/orders/{$order->id}/packed-photo", ['photo' => $this->photo()], ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertNotNull($order->fresh()->packed_photo);
        Mail::assertSent(PackedPhotoMail::class);
    }

    public function test_customers_cannot_upload_the_wrapped_photo(): void
    {
        $order = Order::first();
        $this->actingAs($this->customer())
            ->post("/api/admin/orders/{$order->id}/packed-photo", ['photo' => $this->photo()], ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    // ---------- occasions calendar ----------

    public function test_customer_saves_an_occasion_and_sees_only_their_own(): void
    {
        $this->actingAs($this->customer());
        $this->postJson('/api/occasions', ['person_name' => 'Teta', 'type' => 'birthday', 'month' => 3, 'day' => 9])->assertCreated();
        $this->postJson('/api/occasions', ['person_name' => 'Nobody', 'type' => 'birthday', 'month' => 4, 'day' => 31])->assertStatus(422);

        $other = User::where('role', 'customer')->where('email', '!=', 'customer@salla.jo')->first();
        $theirs = $other->occasions()->create(['person_name' => 'X', 'type' => 'other', 'month' => 1, 'day' => 1]);

        $names = collect($this->getJson('/api/occasions')->json('data'))->pluck('person_name');
        $this->assertContains('Teta', $names);
        $this->assertNotContains('X', $names);
        $this->deleteJson('/api/occasions/' . $theirs->id)->assertNotFound();
    }

    public function test_the_reminder_is_emailed_once_a_week_before(): void
    {
        Mail::fake();
        Occasion::query()->delete();
        $date = today()->addDays(7);
        $occasion = $this->customer()->occasions()->create(['person_name' => 'Mama', 'type' => 'birthday', 'month' => $date->month, 'day' => $date->day, 'remind_days' => 7]);
        $this->customer()->occasions()->create(['person_name' => 'Later', 'type' => 'birthday', 'month' => today()->addDays(40)->month, 'day' => today()->addDays(40)->day]);

        $this->artisan('salla:remind-occasions')->assertSuccessful();
        $this->artisan('salla:remind-occasions')->assertSuccessful();   // second run: nothing new

        Mail::assertSent(OccasionReminderMail::class, 1);
        $this->assertNotNull($occasion->fresh()->last_reminded_on);
    }

    /** A January date reminded in December is one reminder, not one a day until the new year; next year it comes again. */
    public function test_a_reminder_across_the_new_year_is_sent_once_and_again_next_year(): void
    {
        Mail::fake();
        Occasion::query()->delete();
        $this->customer()->occasions()->create(['person_name' => 'Mama', 'type' => 'birthday', 'month' => 1, 'day' => 2, 'remind_days' => 7]);

        foreach (['2026-12-26', '2026-12-27', '2027-01-01', '2027-01-02', '2027-01-03'] as $day) {
            $this->travelTo($day . ' 08:00');
            $this->artisan('salla:remind-occasions')->assertSuccessful();
        }
        Mail::assertSent(OccasionReminderMail::class, 1);

        $this->travelTo('2027-12-26 08:00');
        $this->artisan('salla:remind-occasions')->assertSuccessful();
        Mail::assertSent(OccasionReminderMail::class, 2);
    }
}
