<?php

namespace Tests\Feature;

use App\Models\Basket;
use App\Services\CardDesignerService;
use App\Services\GeminiService;
use App\Support\SvgDrawing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CardDesignerTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_an_ai_drawing_keeps_only_plain_shapes(): void
    {
        $evil = '<g onclick="alert(1)"><script>alert(1)</script><circle cx="0" cy="0" r="40" fill="#ff0000" onload="x()"/>'
            . '<ellipse cx="0" cy="40" rx="50" ry="30" fill="url(javascript:alert(1))" style="fill:red"/>'
            . '<path d="M0 0 L10 10 Z" stroke="#000" transform="translate(5 5) rotate(10)"/>'
            . '<image href="https://evil.test/x.png"/><a href="javascript:alert(1)"><rect width="10" height="10"/></a>'
            . '<foreignObject><div>hi</div></foreignObject><text>hello</text><rect x="1" y="2" width="3" height="4"/></g>';

        $clean = SvgDrawing::clean($evil);

        $this->assertNotNull($clean);
        foreach (['script', 'onclick', 'onload', 'javascript', 'style', 'image', 'href', 'foreignObject', '<a', '<text', 'url('] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $clean, "'{$bad}' must not survive");
        }
        $this->assertStringContainsString('<circle cx="0" cy="0" r="40" fill="#ff0000"/>', $clean);
        $this->assertStringContainsString('transform="translate(5 5) rotate(10)"', $clean);
    }

    public function test_entities_and_junk_are_refused(): void
    {
        $xxe = '<?xml version="1.0"?><!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><svg><g><circle r="&e;"/></g></svg>';
        $this->assertNull(SvgDrawing::clean($xxe));
        $this->assertNull(SvgDrawing::clean('not svg at all'));
        $this->assertNull(SvgDrawing::clean('<circle r="4"/>'));   // too little to be a drawing
    }

    public function test_words_inside_other_words_do_not_pick_the_drawing(): void
    {
        config(['services.gemini.key' => null]);   // the rules alone, no AI
        $designer = app(CardDesignerService::class);

        $this->assertSame('cake', $designer->design('عيد ميلاد سعيد', null)['motif']);
        $this->assertSame('lanterns', $designer->design('رمضان كريم وعيد مبارك', null)['motif']);
        // "سعيد" holds "عيد", "وردي" (pink) holds "ورد", "moment" holds "mom": none of them is a drawing
        $this->assertNotSame('lanterns', $designer->design('يوم سعيد', null)['motif']);
        $this->assertNotSame('flowers', $designer->design('بطاقة وردية', null)['motif']);
        $this->assertNotSame('flowers', $designer->design('a quiet moment', null)['motif']);
        // Arabic words still match with their prefixes and endings
        $this->assertSame('plane', $designer->design('بالطيارة', null)['motif']);
        $this->assertSame('flowers', $designer->design('الورود', null)['motif']);
    }

    public function test_a_scene_keeps_its_subject_when_it_only_holds_something_we_draw(): void
    {
        $drawing = '<g><circle cx="0" cy="0" r="60" fill="#888888"/><circle cx="-20" cy="-10" r="6" fill="#111111"/><circle cx="20" cy="-10" r="6" fill="#111111"/></g>';
        $ask = function (string $description, string $subject) use ($drawing) {
            $gemini = $this->mock(GeminiService::class);
            $gemini->shouldReceive('isEnabled')->andReturn(true);
            $gemini->shouldReceive('json')->andReturn(['subject' => $subject, 'motif' => 'custom', 'drawing' => $drawing, 'headline' => 'Hi']);

            return app(CardDesignerService::class)->design($description, null)['motif'];
        };

        $this->assertSame('custom', $ask('a cat holding a heart', 'a cat holding a heart'));
        $this->assertSame('custom', $ask('قطة ماسكة قلب', 'a cat holding a red heart'));
        $this->assertSame('custom', $ask('a heart and a cat', 'a heart and a cat'));
        // our own finished drawing still wins when it is the whole subject
        $this->assertSame('hearts', $ask('a big red heart', 'a big red heart'));
        $this->assertSame('cake', $ask('a birthday cake with candles', 'a birthday cake with candles'));
    }

    public function test_a_saved_ai_card_never_stores_an_unsafe_drawing(): void
    {
        $this->withSession([]);
        $basket = Basket::where('is_active', true)->first();
        $this->putJson('/api/cart/basket', ['basket_id' => $basket->id])->assertOk();

        $this->postJson('/api/cart/card', [
            'source' => 'ai',
            'message' => 'Hi',
            'design' => ['paper' => '#FFFFFF', 'ink' => '#000000', 'accent' => '#FF0000', 'motif' => 'custom',
                'drawing' => '<g><script>alert(1)</script><circle r="9" fill="#f00"/><circle r="5" fill="#fff"/><rect width="4" height="4"/></g>',
                'evil' => '<script>'],
        ])->assertOk();

        $stored = json_encode(session()->all());
        $this->assertStringNotContainsString('script', $stored);
        $this->assertStringContainsString('circle', $stored);
    }
}
