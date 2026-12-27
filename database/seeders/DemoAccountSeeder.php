<?php

namespace Database\Seeders;

use App\Models\Basket;
use App\Models\CardDesign;
use App\Models\Favorite;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One customer with a long, full history, to show the account pages:  php artisan db:seed --class=DemoAccountSeeder
 *   demo@salla.jo / the same password as the other demo accounts (UserSeeder)
 * 24 orders over nine months, each with a card whose QR code opens, and 14 occasions through the year.
 * It sends no email and leaves the stock as it is. Run again, it changes nothing: the QR codes stay valid.
 */
class DemoAccountSeeder extends Seeder
{
    // recipient, phone, city, area, street
    private const PEOPLE = [
        'mama' => ['Mama', '0795550101', 'Amman', 'Khalda', 'Wasfi Al Tal St'],
        'baba' => ['Baba', '0795550101', 'Amman', 'Khalda', 'Wasfi Al Tal St'],
        'teta' => ['Teta Huda', '0775550102', 'Salt', 'Al Balqa', 'Al Maidan St'],
        'yara' => ['Yara Nimri', '0785550103', 'Amman', 'Sweifieh', 'Ali Nasouh St'],
        'omar' => ['Omar Al Khatib', '0795550104', 'Irbid', 'University St', 'Al Jamea St'],
        'rasha' => ['Rasha Odeh', '0775550105', 'Amman', 'Abdoun', 'Prince Hashem St'],
        'samer' => ['Dr. Samer Haddad', '0795550106', 'Amman', 'Shmeisani', 'Queen Noor St'],
        'maya' => ['Maya Saleh', '0785550107', 'Aqaba', 'Al Shallaleh', 'Corniche St'],
        'khaled' => ['Khaled Nasser', '0795550108', 'Madaba', 'City Centre', 'King Talal St'],
        'dana' => ['Dana Qasem', '0775550109', 'Zarqa', 'New Zarqa', 'Mecca St'],
    ];

    // paper, ink, accent, layout, pattern, border, font: the looks the AI designer gives these drawings
    private const LOOKS = [
        'cake' => ['#FFF6EE', '#3B2418', '#D9736A', 'classic', 'dots', 'dots', 'script'],
        'graduation' => ['#FFFBF2', '#1C2541', '#C9A24D', 'frame', 'grain', 'double', 'serif'],
        'baby' => ['#F3F7FB', '#2E3A4D', '#7FA6CF', 'classic', 'dots', 'dots', 'script'],
        'rings' => ['#FFFCF7', '#2B2118', '#C9A24D', 'frame', 'grain', 'double', 'serif'],
        'home' => ['#FBF4EF', '#3A231A', '#B8532F', 'classic', 'none', 'wavy', 'serif'],
        'coffee' => ['#F5EDE3', '#3A2619', '#A0673F', 'classic', 'grain', 'wavy', 'script'],
        'flowers' => ['#FBF3EE', '#4B2E25', '#D98B73', 'corner', 'none', 'wavy', 'script'],
        'leaves' => ['#F1F4EC', '#24362A', '#6F8F72', 'corner', 'none', 'wavy', 'serif'],
        'car' => ['#FFF8F0', '#2B2118', '#C0392B', 'classic', 'dots', 'dots', 'script'],
        'plane' => ['#EEF4F8', '#1E2E45', '#3F6F93', 'classic', 'none', 'wavy', 'serif'],
    ];

    /**
     * Newest first: days ago, status, who it was for, the gift, the card (a ready design, or 'ai:drawing' + its title),
     * the message, and the answer the recipient left, if any.
     * The gift: 'set:' + the occasion of a ready-made gift, or a basket + the words its products are found by.
     */
    private const ORDERS = [
        [0, 'pending', 'mama', ['Floral Bushel Basket', 'Red Roses', 'Latte', 'Croissant', 'Cheesecake'], 'Blush Garden', null, 'صباح الورد يا ماما. هاي شوية من حنّيتك إلنا كل يوم.', null],
        [1, 'confirmed', 'rasha', 'set:coffee', 'ai:coffee', 'Good Morning', 'Your first coffee of the new year is on me. Miss our long mornings!', null],
        [2, 'preparing', 'samer', 'set:get-well', 'Calm Leaves', null, 'Wishing you a quick recovery, doctor. Now it is your turn to rest.', null],
        [3, 'out_for_delivery', 'dana', ['Pink Gingham Kraft Tray', 'Pink Roses', 'Hot Chocolate', 'Cookies'], 'ai:baby', 'أهلاً بالمولود', 'مبروك ما إجاكم يا دانا! يتربّى بعزّكم ودلالكم.', null],
        [9, 'delivered', 'yara', 'set:love', 'Balloon Party', null, 'Happy birthday to the one who knows all my secrets. Same time next year?', 'I cried, then I ate all the cheesecake. Love you!'],
        [16, 'delivered', 'baba', ['Rustic Kraft-Lined Crate', 'Turkish Coffee', 'Arabic Coffee', 'Pomegranate', 'Chocolate Bar', 'Scarf'], 'Simple Leaves', null, 'للي علّمني إنه أحلى قهوة هي اللي بنشربها سوا. بحبك يا بابا.', 'الله يرضى عليكي يا بنتي. القهوة طيبة وإنتِ أطيب.'],
        [24, 'delivered', 'omar', 'set:breakfast', 'ai:car', 'مبروك السيارة', 'مبروك السيارة يا عمر! أول مشوار علينا.', null],
        [33, 'delivered', 'maya', ['Blue Gingham Seagrass Tray', 'Blue Roses', 'Lemonade', 'Fruit Salad', 'Granola'], 'Sea Breeze', null, 'A little breakfast by the sea. Wish I was there with you.', 'Best surprise ever! Aqaba is waiting for you.'],
        [41, 'cancelled', 'khaled', 'set:breakfast', 'Celebration', null, 'Good luck in your first week at the new job!', null],
        [47, 'delivered', 'teta', ['Olive Gingham Wicker Basket', 'Yellow Roses', 'Apple Juice', 'Almonds', 'Pancakes'], 'Blush Garden', null, 'تيتا يا أحلى تيتا، الله يخليلنا ضحكتك.', 'حبيبة قلبي إنتِ. وصلت الهدية وفرّحتيني.'],
        [58, 'delivered', 'rasha', ['Brushed Gold Oval Basket', 'Pink Roses', 'Chocolate Bar', 'Cheesecake', 'Mocha'], 'ai:rings', 'ألف مبروك', 'ألف مبروك الخطوبة يا رشا! الفرحة لابقتلك.', 'أحلى صاحبة بالدنيا، عقبالك!'],
        [66, 'delivered', 'khaled', ['Wooden Carry Caddy', 'American Coffee', 'Halloumi', 'Cookies', 'Lemonade'], 'Coffee Date', null, 'For the longest exam week. You have got this.', null],
        [79, 'delivered', 'mama', 'set:love', 'Beating Heart', null, 'بدون مناسبة. بس لأنك ماما.', 'أحلى هدية هي إنتِ.'],
        [92, 'delivered', 'samer', ['Twine-Tied Kraft Box', 'Arabic Coffee', 'Turkish Coffee', 'Chocolate Bar'], 'Little Gift', null, 'Thank you for taking such good care of my father.', 'Very kind of you. Please tell him to keep walking every day.'],
        [104, 'delivered', 'yara', 'set:get-well', 'ai:leaves', 'سلامتك', 'سلامتك يا يارا. ارتاحي، والمحاضرات عليّ.', null],
        [118, 'delivered', 'dana', ['Red Gingham Picnic Basket', 'Halloumi', 'Fruit Salad', 'Lemonade', 'Croissant', 'Cookies'], 'ai:home', 'Home Sweet Home', 'To many happy mornings in your new home.', 'The first breakfast in the new kitchen was yours!'],
        [131, 'delivered', 'omar', 'set:coffee', 'Golden Stars', null, 'مبروك الترقية يا أخوي! كنت عارفة إنك قدّها.', 'تعبك وصل يا غالية، شكراً.'],
        [147, 'delivered', 'teta', ['Sage Botanical Carry Box', 'Pomegranate', 'Fruit Salad', 'Granola'], 'Calm Leaves', null, 'Fresh fruit and lots of love, Teta. Get well soon.', null],
        [162, 'delivered', 'maya', 'set:breakfast', 'ai:graduation', 'Congrats, Grad', 'Four years, a thousand coffees, one very proud friend. Congratulations!', 'We did it!! Thank you for every single coffee.'],
        [178, 'delivered', 'khaled', ['Steel Mesh Carry Basket', 'Caesar', 'Lemonade', 'Avocado Toast', 'Cookies'], 'Balloon Party', null, 'كل عام وإنت بخير يا خالد. سنة كلها نجاح.', null],
        [199, 'delivered', 'baba', 'set:get-well', 'ai:flowers', 'إلك', 'الحمد لله على سلامتك يا بابا. البيت نوّر برجعتك.', 'الله يسلّمك يا روح أبوكي.'],
        [221, 'delivered', 'rasha', ['Mustard Gingham Round Basket', 'Yellow Roses', 'Latte', 'Pancakes'], 'Little Sunshine', null, 'Just because it is Sunday and you deserve pancakes.', null],
        [240, 'delivered', 'dana', 'set:coffee', 'ai:plane', 'رحلة سعيدة', 'سفرة سعيدة يا دانا! لا تنسي تبعتيلنا صور.', 'أول صورة إلك من الطيارة!'],
        [262, 'delivered', 'mama', ['Linen-Lined Wicker Hamper', 'Red Roses', 'Scarf', 'Hot Chocolate', 'Croissant', 'Cheesecake', 'Pomegranate'], 'Candle Wishes', null, 'كل سنة وإنتِ سالمة يا ماما. كل شي حلو فيّ منك.', 'الله يخليلي ياكي يا عمري.'],
    ];

    // days from today (so some are always close), who, relation, type, note
    private const OCCASIONS = [
        [3, 'Yara', 'best friend', 'birthday', 'Loves cheesecake, no dark chocolate'],
        [8, 'ماما وبابا', null, 'anniversary', '31 سنة سوا'],
        [15, 'Omar', 'brother', 'birthday', 'Black coffee, always'],
        [29, 'رشا وليث', null, 'anniversary', 'ذكرى الخطوبة'],
        [44, 'تيتا هدى', 'grandmother', 'birthday', 'بتحب الورد الأصفر'],
        [67, 'Dana', 'friend', 'birthday', null],
        [84, 'عيد الأم', 'mum', 'other', 'ورد أحمر وكرت بخط الإيد'],
        [103, 'بابا', 'dad', 'birthday', 'قهوة تركية وشال دافي'],
        [128, 'Maya', 'friend', 'birthday', 'Send it to Aqaba'],
        [156, 'Khaled', 'cousin', 'graduation', 'Engineering, University of Jordan'],
        [189, 'Sara', 'sister', 'graduation', 'High school results day'],
        [231, 'ماما', 'mum', 'birthday', 'توليب أبيض وقهوة عربية'],
        [274, 'Dr. Samer', null, 'other', 'A thank-you, every year'],
        [318, 'Sara', 'sister', 'birthday', 'Pink everything'],
    ];

    public function run(): void
    {
        if (! DatabaseSeeder::wantsDemoData()) {
            $this->command?->error('Demo data is switched off on this server (config/salla.php, demo_data).');

            return;
        }
        if (User::where('email', 'demo@salla.jo')->exists()) {
            $this->command?->warn('demo@salla.jo is already there: nothing changed.');

            return;
        }

        $user = User::create([
            'name' => 'Layan Al Khatib',
            'email' => 'demo@salla.jo',
            'password' => 'Salla@2026',
            'phone' => '0795550100',
            'city' => 'Amman',
            'address' => 'Khalda, Wasfi Al Tal St, Bldg 27',
            'email_verified_at' => now()->subDays(270),
            'created_at' => now()->subDays(270),
        ]);

        foreach (self::ORDERS as $n => $row) {
            $this->order($user, $n, ...$row);
        }
        $this->occasions($user);
        $this->favorites($user);

        $this->command?->info("demo@salla.jo: {$user->orders()->count()} orders, {$user->occasions()->count()} occasions.");
    }

    private function order(User $user, int $n, int $daysAgo, string $status, string $who, string|array $gift, string $card, ?string $title, string $message, ?string $answer): void
    {
        [$name, $phone, $city, $area, $street] = self::PEOPLE[$who];
        $placed = $daysAgo === 0 ? now()->subHours(2) : now()->subDays($daysAgo)->setTime(9 + $n * 5 % 12, $n * 17 % 60);
        // the four still on their way arrive in the next days; the others came two days after the order
        $delivery = match ($status) {
            'pending' => today()->addDays(3),
            'confirmed' => today()->addDays(2),
            'preparing' => today()->addDay(),
            'out_for_delivery' => today(),
            default => $placed->copy()->addDays(2)->startOfDay(),
        };
        $delivered = $status === 'delivered' ? $delivery->copy()->setTime(10 + $n % 7, 20) : null;
        $byCard = $n % 3 === 1;

        $set = is_string($gift) ? $this->readyMade(Str::after($gift, 'set:'), $n) : null;
        $basket = $set ? null : (Basket::where('is_active', true)->where('name', $gift[0])->first() ?? Basket::orderBy('id')->firstOrFail());
        $products = $set ? collect() : $this->products(array_slice($gift, 1), $basket->max_items);
        $productsTotal = $products->sum(fn ($line) => $line['product']->price * $line['quantity']);

        $drawing = Str::startsWith($card, 'ai:') ? Str::after($card, 'ai:') : null;
        $design = $drawing ? null : (CardDesign::where('name', $card)->first() ?? CardDesign::orderBy('id')->firstOrFail());
        $cardPrice = $drawing ? config('salla.ai_card_price') : (float) $design->price;
        $fee = config('salla.delivery_fee');

        $order = $user->orders()->create([
            'reference' => 'SL-' . $placed->format('ymd') . '-' . strtoupper(Str::random(4)),
            'basket_id' => $basket?->id,
            'ready_made_basket_id' => $set?->id,
            'ready_made_contents' => $set?->contents,
            'basket_name' => ($set ?? $basket)->name,
            'basket_price' => ($set ?? $basket)->price,
            'products_total' => $productsTotal,
            'card_price' => $cardPrice,
            'delivery_fee' => $fee,
            'total' => ($set ?? $basket)->price + $productsTotal + $cardPrice + $fee,
            'recipient_name' => $name,
            'recipient_phone' => $phone,
            'city' => $city,
            'area' => $area,
            'street' => $street,
            'building' => (string) (4 + $n * 7 % 50),
            'floor' => (string) ($n % 5),
            'delivery_date' => $delivery,
            'payment_method' => $byCard ? 'card' : 'cash',
            'payment_status' => $status === 'delivered' || ($byCard && $status !== 'cancelled') ? 'paid' : 'unpaid',
            'status' => $status,
            'cancelled_at' => $status === 'cancelled' ? $placed->copy()->addHours(3) : null,
            'delivered_at' => $delivered,
            'created_at' => $placed,
            'updated_at' => $delivered ?? $placed,
        ]);

        foreach ($products as $line) {
            $order->items()->create([
                'product_id' => $line['product']->id,
                'product_name' => $line['product']->name,
                'unit_price' => $line['product']->price,
                'quantity' => $line['quantity'],
                'line_total' => $line['product']->price * $line['quantity'],
                'created_at' => $placed,
            ]);
        }

        $opened = $delivered?->copy()->addHours(2);
        $order->card()->create([
            'card_design_id' => $design?->id,
            'source' => $drawing ? 'ai' : 'template',
            'sender_name' => preg_match('/\p{Arabic}/u', $message) ? 'ليان' : 'Layan',
            'message' => $message,
            'design' => $drawing ? $this->look($drawing, $title) : null,
            'qr_token' => Str::random(32),
            'opened_at' => $opened,
            'views' => $opened ? 1 + $n % 6 : 0,
            'reply_name' => $answer ? Str::before($name, ' ') : null,
            'reply_message' => $answer,
            'replied_at' => $answer ? $opened?->copy()->addMinutes(25) : null,
            'created_at' => $placed,
        ]);
    }

    private function readyMade(string $occasion, int $n): ReadyMadeBasket
    {
        $sets = ReadyMadeBasket::where('is_active', true)->where('occasion', $occasion)->orderBy('id')->get();
        $sets = $sets->isEmpty() ? ReadyMadeBasket::orderBy('id')->get() : $sets;

        return $sets[$n % $sets->count()];
    }

    /** The first product whose name holds each word; two of a few of them, as people do. Never more than the basket holds. */
    private function products(array $words, int $room)
    {
        $found = collect($words)
            ->map(fn ($word) => Product::where('is_active', true)->where('name', 'like', "%{$word}%")->orderBy('id')->first())
            ->filter()->unique('id')->take($room)->values();
        $found = $found->isEmpty() ? Product::where('is_active', true)->orderBy('id')->take(3)->get() : $found;
        $free = $room - $found->count();

        return $found->map(function ($product, $i) use (&$free) {
            $quantity = $i % 3 === 1 && $free > 0 ? 2 : 1;
            $free -= $quantity - 1;

            return ['product' => $product, 'quantity' => $quantity];
        });
    }

    private function look(string $drawing, string $title): array
    {
        $look = array_combine(['paper', 'ink', 'accent', 'layout', 'pattern', 'border', 'font'], self::LOOKS[$drawing]);

        return $look + ['motif' => $drawing, 'drawing' => null, 'headline' => $title, 'message' => null];
    }

    private function occasions(User $user): void
    {
        foreach (self::OCCASIONS as [$days, $person, $relation, $type, $note]) {
            $date = Carbon::today()->addDays($days);
            $user->occasions()->create([
                'person_name' => $person,
                'relation' => $relation,
                'type' => $type,
                'month' => $date->month,
                'day' => $date->day,
                'note' => $note,
                'remind_days' => 7,
                // the address is invented: the ones already close count as reminded, so no email goes out for them
                'last_reminded_on' => $days <= 7 ? today() : null,
            ]);
        }
    }

    private function favorites(User $user): void
    {
        $liked = [
            'product' => Product::where('is_active', true)->orderBy('id')->take(4)->pluck('id'),
            'basket' => Basket::where('is_active', true)->orderBy('id')->take(3)->pluck('id'),
            'ready_made' => ReadyMadeBasket::where('is_active', true)->orderBy('id')->take(3)->pluck('id'),
        ];
        foreach ($liked as $type => $ids) {
            foreach ($ids as $id) {
                Favorite::create(['user_id' => $user->id, 'favoritable_type' => $type, 'favoritable_id' => $id]);
            }
        }
    }
}
