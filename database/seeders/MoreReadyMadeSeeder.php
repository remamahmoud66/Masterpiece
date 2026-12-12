<?php

namespace Database\Seeders;

use App\Models\Basket;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use Illuminate\Database\Seeder;

/**
 * Fourteen more ready-made gifts, so every choice in the gift guide (who it's for, occasion, budget)
 * shows at least four baskets. Built only from products we already sell; the bundle price is the
 * separate price less 8%, rounded to a quarter dinar. Safe to run again: existing slugs are skipped.
 *
 * Photos: public/images/photos/ready-made/{slug}-1.webp is a flat lay of the products (studio shots on
 * the house cream), -2 is the basket it comes in. Made by the studio script; used here if present.
 */
class MoreReadyMadeSeeder extends Seeder
{
    public const SETS = [
        // slug => [name, name_ar, occasion, basket, [product slug => qty], recipients, description, description_ar]
        'little-morning' => ['Little Morning', 'صباح صغير', 'breakfast', 'kraft-gift-box',
            ['butter-croissant-duo' => 1, 'homemade-strawberry-jam-300g' => 1, 'lemon-mint-500ml' => 1], ['friend', 'her', 'colleague'],
            'Two butter croissants, homemade strawberry jam and a fresh lemon-mint — a small, bright good morning.',
            'كرواسونين بالزبدة، مربى فراولة بيتي وليمون بالنعنع — صباح صغير ومشرق.'],
        'village-breakfast' => ['Village Breakfast', 'فطور الضيعة', 'breakfast', 'pine-crate',
            ['labneh-balls-in-olive-oil' => 1, 'zaatar-olive-oil-croissant' => 1, 'wild-thyme-honey-250g' => 1, 'fresh-milk-1l' => 1, 'nutty-granola-350g' => 1], ['family', 'mum', 'him'],
            'Labneh in olive oil, a za’atar croissant, wild thyme honey, fresh milk and granola in a pine crate.',
            'لبنة بزيت الزيتون، كرواسون زعتر، عسل زعتر بري، حليب طازة وجرانولا بصندوق صنوبر.'],
        'espresso-hour' => ['Espresso Hour', 'ساعة الإسبريسو', 'coffee', 'kraft-gift-box',
            ['ceramic-espresso-cup' => 1, 'turkish-coffee-medium-roast-250g' => 1, 'dark-chocolate-bar-70' => 1], ['him', 'colleague', 'friend'],
            'A ceramic espresso cup, medium-roast Turkish coffee and a bar of 70% dark chocolate.',
            'فنجان إسبريسو سيراميك، قهوة تركية تحميص وسط ولوح شوكولاتة داكنة 70%.'],
        'cold-brew-mornings' => ['Cold Brew Mornings', 'صباحات القهوة الباردة', 'coffee', 'petite-round-wicker',
            ['cold-brew-bottle-330ml' => 2, 'chocolate-chip-cookies-6' => 1, 'butter-croissant-duo' => 1], ['friend', 'him', 'her'],
            'Two bottles of cold brew, chocolate chip cookies and butter croissants in a small wicker basket.',
            'قنينتين قهوة باردة، كوكيز بالشوكولاتة وكرواسون بالزبدة بسلة قش صغيرة.'],
        'the-coffee-ceremony' => ['The Coffee Ceremony', 'طقوس القهوة', 'coffee', 'noir-window-box',
            ['arabic-coffee-with-cardamom-250g' => 1, 'turkish-coffee-medium-roast-250g' => 1, 'ceramic-espresso-cup' => 1, 'medjool-dates-500g' => 1, 'pistachio-maamoul-8' => 1], ['colleague', 'family', 'him'],
            'Arabic coffee with cardamom, Turkish coffee, an espresso cup, Medjool dates and pistachio maamoul.',
            'قهوة عربية بالهيل، قهوة تركية، فنجان إسبريسو، تمر مجهول ومعمول فستق.'],
        'gentle-recovery' => ['Gentle Recovery', 'شفاء لطيف', 'get-well', 'petite-round-wicker',
            ['wild-thyme-honey-250g' => 1, 'citrus-mix-1kg' => 1, 'lemon-mint-500ml' => 1], ['colleague', 'friend', 'mum'],
            'Wild thyme honey, a kilo of citrus and a lemon-mint — vitamin C and warmth.',
            'عسل زعتر بري، كيلو حمضيات وليمون بالنعنع — فيتامين وحنيّة.'],
        'fresh-start' => ['Fresh Start', 'بداية منعشة', 'get-well', 'pine-crate',
            ['lemon-mint-500ml' => 1, 'pomegranate-juice-500ml' => 1, 'red-apples-6' => 1, 'citrus-mix-1kg' => 1, 'babys-breath-mini-bouquet' => 1], ['friend', 'family', 'her'],
            'Fresh juices, red apples and citrus with a little bouquet of baby’s breath.',
            'عصائر طازة، تفاح أحمر وحمضيات مع باقة صغيرة من زهرة الجبسوفيلا.'],
        'warm-wishes' => ['Warm Wishes', 'أمنيات دافئة', 'get-well', 'oval-picnic-basket',
            ['soft-knitted-scarf' => 1, 'wild-thyme-honey-250g' => 1, 'scented-soy-candle' => 1, 'fresh-milk-1l' => 1], ['mum', 'her', 'partner'],
            'A soft knitted scarf, wild thyme honey, a scented candle and fresh milk — for slow, warm days.',
            'شال صوف ناعم، عسل زعتر بري، شمعة معطّرة وحليب طازة — لأيام دافية وهادية.'],
        'petite-romance' => ['Petite Romance', 'رومانسية صغيرة', 'love', 'blush-magnetic-box',
            ['babys-breath-mini-bouquet' => 1, 'dark-chocolate-bar-70' => 1, 'new-york-cheesecake-slice' => 1], ['partner', 'her'],
            'Baby’s breath, dark chocolate and a slice of New York cheesecake in a blush box.',
            'زهرة الجبسوفيلا، شوكولاتة داكنة وقطعة تشيزكيك نيويورك بعلبة وردية.'],
        'roses-and-bubbles' => ['Roses & Bubbles', 'ورد وفقاعات', 'love', 'noir-window-box',
            ['red-rose-bouquet-7' => 1, 'sparkling-red-grape-750ml' => 1, 'mini-chocolate-fudge-cake' => 1], ['partner', 'her', 'him'],
            'Seven red roses, sparkling red grape and a chocolate fudge cake in a noir window box.',
            'سبع وردات حمراء، عنب أحمر فوّار وكيكة شوكولاتة بعلبة سوداء بشبّاك.'],
        'forever-yours' => ['Forever Yours', 'إلك للأبد', 'love', 'walnut-slide-box',
            ['red-rose-bouquet-7' => 1, 'soft-knitted-scarf' => 1, 'scented-soy-candle' => 1, 'dark-chocolate-bar-70' => 1], ['partner', 'her'],
            'Red roses, a soft knitted scarf, a scented candle and dark chocolate in a walnut box.',
            'ورد أحمر، شال صوف ناعم، شمعة معطّرة وشوكولاتة داكنة بعلبة خشب جوز.'],
        'iftar-table' => ['Iftar Table', 'سفرة الإفطار', 'ramadan', 'olive-wood-tray',
            ['medjool-dates-500g' => 1, 'pomegranate-juice-500ml' => 2, 'labneh-balls-in-olive-oil' => 1, 'zaatar-olive-oil-croissant' => 1], ['family', 'mum'],
            'Medjool dates, two pomegranate juices, labneh in olive oil and a za’atar croissant on an olive wood tray.',
            'تمر مجهول، عصيرين رمان، لبنة بزيت الزيتون وكرواسون زعتر على صينية خشب زيتون.'],
        'suhoor-box' => ['Suhoor Box', 'صندوق السحور', 'ramadan', 'kraft-gift-box',
            ['medjool-dates-500g' => 1, 'fresh-milk-1l' => 1, 'nutty-granola-350g' => 1], ['family', 'friend', 'him'],
            'Dates, fresh milk and nutty granola — everything for a light suhoor.',
            'تمر، حليب طازة وجرانولا بالمكسرات — كل اللي بدك ياه لسحور خفيف.'],
        'eid-majlis' => ['Eid Majlis', 'مجلس العيد', 'ramadan', 'grand-lidded-hamper',
            ['arabic-coffee-with-cardamom-250g' => 1, 'pistachio-maamoul-8' => 2, 'medjool-dates-500g' => 1, 'scented-soy-candle' => 1, 'babys-breath-mini-bouquet' => 1], ['family', 'colleague', 'mum'],
            'Arabic coffee, two boxes of pistachio maamoul, dates, a candle and flowers for the Eid sitting room.',
            'قهوة عربية، علبتين معمول فستق، تمر، شمعة وورد لمجلس العيد.'],
    ];

    public function run(): void
    {
        foreach (self::SETS as $slug => [$name, $nameAr, $occasion, $basketSlug, $items, $recipients, $desc, $descAr]) {
            if (ReadyMadeBasket::where('slug', $slug)->exists()) {
                continue;
            }
            $basket = Basket::where('slug', $basketSlug)->first();
            $products = Product::whereIn('slug', array_keys($items))->get()->keyBy('slug');
            if (! $basket || $products->count() !== count($items)) {
                continue;   // a product or basket is missing in this catalogue: skip rather than build a broken gift
            }

            $separate = (float) $basket->price;
            foreach ($items as $p => $qty) {
                $separate += (float) $products[$p]->price * $qty;
            }
            $set = ReadyMadeBasket::create([
                'name' => $name, 'name_ar' => $nameAr, 'slug' => $slug,
                'occasion' => $occasion, 'recipients' => $recipients,
                'description' => $desc, 'description_ar' => $descAr,
                'price' => round($separate * .92 * 4) / 4,   // 8% less than buying each piece, to the quarter dinar
                'is_active' => true,
                'stock' => 12,
                // a package: what is inside, written out (not linked to the shop's products)
                'contents' => collect($items)->map(fn ($qty, $p) => ['name' => $products[$p]->name, 'name_ar' => $products[$p]->name_ar, 'quantity' => $qty])->values()->all(),
            ]);

            foreach ([1, 2] as $i) {
                $path = "images/photos/ready-made/{$slug}-{$i}.webp";
                if (is_file(public_path($path))) {
                    $set->images()->create(['path' => $path, 'sort_order' => $i - 1]);
                }
            }
        }
    }
}
