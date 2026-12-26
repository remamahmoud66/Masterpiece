<?php

namespace Tests\Feature;

use App\Models\Order;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Every text of the site must be right in both languages:
 * - numbers take the right form (Arabic: 1 / 2–10 / 11+, English: 1 / many)
 * - a new order does not tell the customer "received" (تم الاستلام reads as "delivered")
 * - Arabic text uses the Arabic comma and full day names
 * - every text the React pages show has its Arabic translation
 * No database is needed: these are translations and formats only.
 */
class TranslationsTest extends TestCase
{
    protected function tearDown(): void
    {
        app()->setLocale('en');
        parent::tearDown();
    }

    public function test_counts_take_the_right_arabic_form(): void
    {
        app()->setLocale('ar');
        $key = 'Too many wrong passwords for this account. Try again in :count minute, or reset your password.|Too many wrong passwords for this account. Try again in :count minutes, or reset your password.';

        $this->assertStringContainsString('بعد دقيقة،', trans_choice($key, 1));
        $this->assertStringContainsString('بعد 3 دقائق،', trans_choice($key, 3));
        $this->assertStringContainsString('بعد 15 دقيقة،', trans_choice($key, 15));

        $days = 'Reorder :item first: :stock left, about :count day of sales.|Reorder :item first: :stock left, about :count days of sales.';
        $this->assertStringContainsString('4 أيام', trans_choice($days, 4, ['item' => 'x', 'stock' => 1]));
        $this->assertStringContainsString('12 يوم', trans_choice($days, 12, ['item' => 'x', 'stock' => 1]));
    }

    public function test_counts_take_the_right_english_form(): void
    {
        $key = 'Too many wrong passwords for this account. Try again in :count minute, or reset your password.|Too many wrong passwords for this account. Try again in :count minutes, or reset your password.';

        $this->assertStringContainsString('in 1 minute,', trans_choice($key, 1));
        $this->assertStringContainsString('in 15 minutes,', trans_choice($key, 15));
    }

    public function test_a_new_order_does_not_say_it_was_received(): void
    {
        app()->setLocale('ar');

        $this->assertNotSame('تم الاستلام', __('order_status.pending'));
        $this->assertSame('تم التوصيل', __('order_status.delivered'));
    }

    public function test_arabic_addresses_and_dates_use_arabic_punctuation(): void
    {
        app()->setLocale('ar');
        $order = new Order(['city' => 'Amman', 'area' => 'الصويفية', 'street' => 'شارع المدينة', 'building' => '34']);

        $this->assertSame('عمّان، الصويفية، شارع المدينة، عمارة 34', $order->fullAddress());
        $this->assertSame('', (new Order)->fullAddress());   // the recipient has not chosen yet: nothing, not a lonely "Bldg"
        $this->assertSame('الجمعة، 4 ديسمبر', Carbon::parse('2026-12-04')->translatedFormat(__('D, j M')));

        app()->setLocale('en');
        $this->assertSame('Fri, 4 Dec', Carbon::parse('2026-12-04')->translatedFormat(__('D, j M')));
    }

    public function test_every_text_on_the_react_pages_has_an_arabic_translation(): void
    {
        $arabic = json_decode(file_get_contents(lang_path('ar.json')), true);
        $missing = [];

        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('react'), \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (! preg_match('/\.jsx?$/', $file)) {
                continue;
            }
            // t('…') and tc('…', n): the first argument when it is written out in quotes
            preg_match_all("/\\bt[c]?\\('((?:[^'\\\\]|\\\\.)+)'/", file_get_contents($file), $found);
            foreach ($found[1] as $text) {
                $text = str_replace("\\'", "'", $text);
                if (preg_match('/^[a-z_]+\.$/', $text)) {
                    continue;   // "motif." + a name: the full key is built at run time
                }
                if (! array_key_exists($text, $arabic)) {
                    $missing[] = basename($file) . ': ' . $text;
                }
            }
        }

        $this->assertSame([], $missing, 'Texts without an Arabic translation');
    }
}
