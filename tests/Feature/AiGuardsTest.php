<?php

namespace Tests\Feature;

use App\Models\Basket;
use App\Models\Product;
use App\Models\User;
use App\Services\AdminInsightsService;
use App\Services\CardDesignerService;
use App\Services\GiftAssistantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Round 10, the AI review (every AI feature tried live first, then fixed):
 * - the gift assistant reads the right budget, and repairs / tops up a nearly-right AI basket instead of throwing it away
 * - the card designer finds the drawing before an Arabic comma, and keeps the message readable
 * - the admin advice shows only real sentences and is not asked again for the same numbers
 * - basket ideas use only products on sale, and fill both languages of the draft
 * Gemini is never called for real: Http::fake answers in its place.
 */
class AiGuardsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    /** Gemini answers this JSON (for every call). */
    private function geminiSays(array $json): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => json_encode($json, JSON_UNESCAPED_UNICODE)]]]]],
        ])]);
    }

    public function test_the_budget_is_the_number_next_to_the_money_word(): void
    {
        $assistant = app(GiftAssistantService::class);   // no AI key: the simple rules build the basket

        $this->assertEquals(35, $assistant->suggest('my dad is 60 and loves coffee, budget 35')['suggestion']['budget']);
        $this->assertEquals(30, $assistant->suggest('هدية لجدتي عمرها ٨٠ بحدود ٣٠ دينار')['suggestion']['budget']);
        $this->assertEquals(20, $assistant->suggest('2 croissants and coffee for 20')['suggestion']['budget']);
    }

    public function test_an_ai_basket_over_the_budget_is_repaired_not_thrown_away(): void
    {
        $basket = Basket::available()->orderBy('max_items', 'desc')->first();
        $honey = Product::available()->orderByDesc('price')->first();
        $this->geminiSays(['basket_id' => $basket->id, 'items' => [['product_id' => $honey->id, 'quantity' => 9]], 'reply' => 'A golden basket.']);

        $result = app(GiftAssistantService::class)->suggest('something nice for 25 JOD');
        $suggestion = $result['suggestion'];

        $this->assertSame($basket->id, $suggestion['basket']['id']);            // the AI's own basket is kept
        $this->assertLessThanOrEqual(25, $suggestion['total']);                 // ...brought inside the budget
        $this->assertStringNotContainsString('golden', $result['reply']);       // its words described the old basket
    }

    public function test_a_small_ai_basket_is_topped_up_with_the_same_kind(): void
    {
        $basket = Basket::available()->orderBy('max_items', 'desc')->first();
        $croissant = Product::available()->whereHas('category', fn ($q) => $q->where('slug', 'breakfast'))->orderBy('price')->first();
        $this->geminiSays(['basket_id' => $basket->id, 'items' => [['product_id' => $croissant->id, 'quantity' => 1]], 'reply' => 'A breakfast gift.']);

        $suggestion = app(GiftAssistantService::class)->suggest('breakfast, 30 JOD')['suggestion'];

        $this->assertGreaterThanOrEqual(24, $suggestion['total']);   // 80% of the budget
        $this->assertLessThanOrEqual(30, $suggestion['total']);
        $breakfast = Product::whereHas('category', fn ($q) => $q->where('slug', 'breakfast'))->pluck('id')->all();
        foreach ($suggestion['items'] as $item) {
            $this->assertContains($item['id'], $breakfast);   // breakfast stays breakfast
        }
    }

    public function test_the_drawing_is_found_before_an_arabic_comma(): void
    {
        $design = app(CardDesignerService::class)->design('مبروك التخرج، نجوم ذهبية', null);   // no AI key: the rules

        $this->assertSame('graduation', $design['motif']);
    }

    public function test_an_unreadable_ai_text_colour_is_replaced(): void
    {
        $this->geminiSays(['paper' => '#FFFFFF', 'ink' => '#F4F4F4', 'accent' => '#B8532F', 'motif' => 'confetti',
            'layout' => 'classic', 'pattern' => 'none', 'border' => 'wavy', 'font' => 'serif', 'headline' => '', 'message' => 'Hi']);

        $design = app(CardDesignerService::class)->design('a happy card', null);

        $this->assertSame('#2B1D16', $design['ink']);        // dark ink on the white paper
        $this->assertNotSame('', $design['headline']);       // and a card always has its wish on top
    }

    public function test_admin_advice_keeps_only_sentences_and_is_not_asked_twice(): void
    {
        $this->geminiSays(['bullets' => ['Prepare 14 pieces.', ['not' => 'text'], '', 'Reorder honey.', 'Stock is fine.', 'A fourth one.']]);
        $insights = app(AdminInsightsService::class);

        $first = $insights->prepAndRestock(3);
        $this->assertSame(['Prepare 14 pieces.', 'Reorder honey.', 'Stock is fine.'], $first['advice']);

        app(AdminInsightsService::class)->prepAndRestock(3);
        Http::assertSentCount(1);   // the same numbers: the saved words, no new AI call
    }

    public function test_basket_ideas_use_only_products_on_sale_and_fill_both_languages(): void
    {
        $this->geminiSays(['ideas' => array_fill(0, 3, ['name' => 'Morning Set', 'name_ar' => 'طقم الصباح', 'description' => 'Fresh things.', 'description_ar' => 'أشياء طازجة.'])]);
        Product::query()->limit(5)->update(['is_active' => false]);   // switched off in the shop
        $off = Product::where('is_active', false)->pluck('id')->all();

        $ideas = app(AdminInsightsService::class)->basketIdeas()['ideas'];
        $this->assertNotEmpty($ideas);

        foreach ($ideas as $idea) {
            $this->assertEmpty(array_intersect($off, array_column($idea['items'], 'id')));
            $this->assertNotNull($idea['basket']);
            $this->assertSame('Fresh things.', $idea['description_en']);
            $this->assertSame('أشياء طازجة.', $idea['description_ar']);
        }

        // the draft made from an idea keeps both descriptions in their own fields
        $admin = User::where('role', 'admin')->first();
        if ($ideas) {
            $idea = $ideas[0];
            $this->actingAs($admin)->postJson('/api/admin/insights/ideas', [
                'name' => $idea['name'], 'name_ar' => $idea['name_ar'], 'description' => $idea['description_en'], 'description_ar' => $idea['description_ar'],
                'basket_id' => $idea['basket']['id'], 'price' => $idea['suggested_price'], 'product_ids' => array_column($idea['items'], 'id'),
            ])->assertCreated();
            $this->assertDatabaseHas('ready_made_baskets', ['name' => 'Morning Set', 'description' => 'Fresh things.', 'description_ar' => 'أشياء طازجة.']);
        }
    }
}
