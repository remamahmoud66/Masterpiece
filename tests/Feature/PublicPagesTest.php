<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_every_public_page_opens(): void
    {
        foreach (['/', '/baskets', '/products', '/login', '/register', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_the_arabic_version_is_right_to_left(): void
    {
        $this->get('/language/ar');

        $this->get('/')->assertOk()->assertSee('dir="rtl"', false)->assertSee('سلة');
    }
}
