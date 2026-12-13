<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// The list pages carry their first data inside the page, so they draw complete at once (no layout shift).
class FirstDataTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function preload(string $html): array
    {
        $this->assertMatchesRegularExpression('/window\.SALLA\.preload = (.*?);   \/\//', $html);
        preg_match('/window\.SALLA\.preload = (.*?);   \/\//', $html, $m);

        return json_decode($m[1], true);
    }

    public function test_a_list_page_carries_the_same_data_the_api_gives(): void
    {
        $cases = [
            '/baskets' => ['/api/pages/baskets', '/api/baskets?sort=price'],
            '/products' => ['/api/pages/products', '/api/products?'],
            '/products?category=coffee' => ['/api/pages/products', '/api/products?category=coffee'],
            '/ready-made' => ['/api/pages/ready-made'],
        ];

        foreach ($cases as $page => $addresses) {
            $data = $this->preload($this->get($page)->assertOk()->getContent());
            $this->assertSame($addresses, array_keys($data), $page);
            foreach ($addresses as $address) {
                $this->assertEquals($this->getJson($address)->assertOk()->json(), $data[$address], "$page → $address");
            }
        }
    }

    public function test_the_first_photo_of_the_list_starts_loading_with_the_page(): void
    {
        $html = $this->get('/baskets')->getContent();
        $first = $this->preload($html)['/api/baskets?sort=price']['data'][0]['images'][0];

        $this->assertStringContainsString('<link rel="preload" as="image" href="' . e($first) . '" fetchpriority="high">', $html);
        $this->assertStringNotContainsString('as="image"', $this->get('/')->getContent());
    }

    public function test_other_pages_carry_nothing_and_nothing_personal_is_ever_written_in(): void
    {
        $this->assertSame([], $this->preload($this->get('/')->getContent()));
        $this->assertSame([], $this->preload($this->get('/products?category=<script>')->getContent()));

        $this->actingAs(User::where('email', 'customer@salla.jo')->first());
        foreach (['/checkout', '/profile', '/my-basket', '/favorites'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertSame([], $this->preload($html), $page);
        }
        $this->assertStringNotContainsString('customer@salla.jo"', json_encode($this->preload($this->get('/baskets')->getContent())));
    }
}
