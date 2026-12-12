<?php

namespace Database\Seeders;

use App\Models\Basket;
use App\Models\BasketType;
use App\Models\CardCategory;
use App\Models\CardDesign;
use App\Models\Category;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->productsAndCategories();
        $this->baskets();
        $this->cards();
        $this->readyMade();
    }

    /**
     * Real photos downloaded from Unsplash (public/images/photos/{folder}/{slug}-1.webp, -2.webp).
     * Empty array when they are missing, then the seeder draws a picture instead.
     */
    private function photos(string $folder, string $slug): array
    {
        $paths = [];
        foreach ([1, 2, 3] as $n) {
            $path = "images/photos/{$folder}/{$slug}-{$n}.webp";
            if (file_exists(public_path($path))) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    private function productsAndCategories(): void
    {
        $categories = [
            ['Breakfast', 'فطور', 'breakfast', 'bi-egg-fried', false],
            ['Coffee', 'قهوة', 'coffee', 'bi-cup-hot', false],
            ['Sweets', 'حلويات', 'sweets', 'bi-cake2', false],
            ['Drinks', 'مشروبات', 'drinks', 'bi-cup-straw', false],
            ['Fresh Fruits', 'فواكه طازجة', 'fruits', 'bi-apple', false],
            ['Accessories', 'إكسسوارات', 'accessories', 'bi-flower1', true],
        ];

        foreach ($categories as $i => [$name, $nameAr, $slug, $icon, $accessory]) {
            Category::create([
                'name' => $name, 'name_ar' => $nameAr, 'slug' => $slug, 'icon' => $icon,
                'is_accessory' => $accessory, 'sort_order' => $i + 1,
            ]);
        }

        // [category, name, name_ar, price, stock, shape, colour, description, description_ar]
        $products = [
            ['breakfast', 'Butter Croissant Duo', 'كرواسون بالزبدة (قطعتين)', 2.500, 40, 'croissant', '#D9A15B', 'Two flaky French-butter croissants, baked fresh on the morning of delivery.', 'قطعتين كرواسون بالزبدة الفرنسية، تنخبز صباح يوم التوصيل.'],
            ['breakfast', "Za'atar & Olive Oil Croissant", 'كرواسون زعتر وزيت زيتون', 2.250, 35, 'croissant', '#B9924F', 'Our signature croissant filled with Jordanian za\'atar and cold-pressed olive oil.', 'كرواسون محشي زعتر أردني وزيت زيتون بكر.'],
            ['breakfast', 'Wild Thyme Honey 250g', 'عسل زعتر بري 250غ', 6.500, 25, 'jar', '#D9962B', 'Raw thyme honey from the hills of Ajloun, in a glass jar.', 'عسل زعتر خام من جبال عجلون بمرطبان زجاجي.'],
            ['breakfast', 'Homemade Strawberry Jam 300g', 'مربى فراولة بيتي 300غ', 3.250, 30, 'jar', '#B8323A', 'Small-batch jam with whole strawberries and a touch of lemon.', 'مربى بكميات صغيرة بحبات فراولة كاملة ولمسة ليمون.'],
            ['breakfast', 'Labneh Balls in Olive Oil', 'كرات لبنة بزيت الزيتون', 4.000, 20, 'jar', '#C9C29A', 'Hand-rolled labneh balls with dried mint, covered in olive oil.', 'كرات لبنة ملفوفة باليد مع نعنع ناشف وزيت زيتون.'],
            ['breakfast', 'Nutty Granola 350g', 'غرانولا بالمكسرات 350غ', 4.500, 28, 'bag', '#C8A27A', 'Oven-baked oats with almonds, pistachio and date syrup.', 'شوفان محمص مع لوز وفستق ودبس تمر.'],

            ['coffee', 'Arabic Coffee with Cardamom 250g', 'قهوة عربية بالهيل 250غ', 5.500, 30, 'bag', '#A8763E', 'Light-roast Arabic coffee ground with green cardamom.', 'قهوة عربية شقراء مطحونة مع هيل أخضر.'],
            ['coffee', 'Turkish Coffee Medium Roast 250g', 'قهوة تركية وسط 250غ', 4.250, 40, 'bag', '#5A3A28', 'Fine-ground medium roast, the classic Amman morning cup.', 'قهوة ناعمة تحميص وسط، فنجان الصبح الأصيل.'],
            ['coffee', 'Ethiopian Single-Origin Beans 250g', 'حبوب قهوة إثيوبية 250غ', 8.500, 4, 'bag', '#2F3E2C', 'Yirgacheffe whole beans with notes of jasmine and berries.', 'حبوب يرغاتشيف كاملة بنكهة الياسمين والتوت.'],
            ['coffee', 'Cold Brew Bottle 330ml', 'كولد برو 330مل', 3.500, 24, 'bottle', '#3B2418', 'Steeped for 18 hours, smooth and naturally sweet.', 'منقوعة 18 ساعة، ناعمة وحلوة بطبيعتها.'],
            ['coffee', 'Ceramic Espresso Cup', 'فنجان إسبريسو سيراميك', 3.750, 22, 'cup', '#E9E1D6', 'Hand-glazed ceramic cup with saucer, made in Jordan.', 'فنجان سيراميك مزجج باليد مع صحن، صناعة أردنية.'],

            ['sweets', 'New York Cheesecake Slice', 'شريحة تشيزكيك نيويورك', 3.500, 20, 'cake', '#F1DDB4', 'Creamy baked cheesecake on a buttery biscuit base.', 'تشيزكيك مخبوز كريمي على قاعدة بسكويت بالزبدة.'],
            ['sweets', 'Mini Chocolate Fudge Cake', 'كيكة شوكولاتة صغيرة', 6.000, 15, 'cake', '#5B3A29', 'A rich four-layer chocolate cake for two.', 'كيكة شوكولاتة غنية من أربع طبقات تكفي لشخصين.'],
            ['sweets', 'Chocolate Chip Cookies (6)', 'كوكيز بالشوكولاتة (6 حبات)', 3.750, 35, 'cookies', '#C99A62', 'Chewy brown-butter cookies with Belgian chocolate.', 'كوكيز طرية بالزبدة المحمصة وشوكولاتة بلجيكية.'],
            ['sweets', 'Pistachio Maamoul (8)', 'معمول بالفستق (8 حبات)', 5.500, 25, 'box', '#E8D9C0', 'Semolina maamoul stuffed with Aleppo pistachio.', 'معمول سميد محشي فستق حلبي.'],
            ['sweets', 'Dark Chocolate Bar 70%', 'لوح شوكولاتة داكنة 70%', 2.750, 50, 'bar', '#3B2418', 'Single-origin dark chocolate with sea-salt flakes.', 'شوكولاتة داكنة أحادية المصدر مع رقائق ملح بحري.'],
            ['sweets', 'Salted Caramel Truffles (9)', 'ترافل كراميل مملح (9 حبات)', 6.750, 3, 'box', '#2B1D16', 'Hand-rolled truffles with a soft salted-caramel heart.', 'ترافل ملفوف باليد بقلب كراميل مملح.'],

            ['drinks', 'Fresh Orange Juice 500ml', 'عصير برتقال طازج 500مل', 2.250, 7, 'bottle', '#F2A33A', 'Cold-pressed Jordan Valley oranges, nothing added.', 'برتقال الأغوار معصور على البارد بدون إضافات.'],
            ['drinks', 'Pomegranate Juice 500ml', 'عصير رمان 500مل', 2.750, 26, 'bottle', '#9E1F3A', 'Pure pomegranate juice, rich in antioxidants.', 'عصير رمان صافي غني بمضادات الأكسدة.'],
            ['drinks', 'Lemon & Mint 500ml', 'ليمون ونعنع 500مل', 2.250, 30, 'bottle', '#C9D36A', 'Fresh lemonade blended with garden mint.', 'ليموناضة طازجة مع نعنع.'],
            ['drinks', 'Fresh Milk 1L', 'حليب طازج 1 لتر', 1.250, 30, 'bottle', '#F4F1EA', 'Full-cream fresh milk from a local farm.', 'حليب طازج كامل الدسم من مزرعة محلية.'],
            ['drinks', 'Sparkling Red Grape 750ml', 'عصير عنب فوار 750مل', 5.500, 16, 'bottle', '#6B1E2E', 'Alcohol-free sparkling grape juice for celebrations.', 'عصير عنب فوار خالي من الكحول للاحتفالات.'],

            ['fruits', 'Citrus Mix 1kg', 'تشكيلة حمضيات 1كغ', 3.000, 25, 'fruit', '#F2A33A', 'Oranges, mandarins and pink grapefruit, rich in vitamin C.', 'برتقال ويوسفي وجريب فروت، غنية بفيتامين C.'],
            ['fruits', 'Red Apples (6)', 'تفاح أحمر (6 حبات)', 2.500, 25, 'fruit', '#B8323A', 'Crisp red apples, hand-picked and polished.', 'تفاح أحمر مقرمش منتقى باليد.'],
            ['fruits', 'Medjool Dates 500g', 'تمر مجهول 500غ', 6.000, 30, 'dates', '#5A2E1C', 'Large soft Medjool dates from the Jordan Valley.', 'تمر مجهول كبير وطري من الأغوار.'],

            ['accessories', 'Red Rose Bouquet (7)', 'باقة ورد أحمر (7 وردات)', 9.000, 15, 'flowers', '#B8323A', 'Seven long-stem red roses wrapped in kraft paper.', 'سبع وردات حمراء طويلة ملفوفة بورق كرافت.'],
            ['accessories', 'White Tulip Bunch', 'باقة توليب أبيض', 10.000, 10, 'flowers', '#F4F1EA', 'Fresh white tulips, calm and elegant.', 'توليب أبيض طازج، هادي وأنيق.'],
            ['accessories', "Baby's Breath Mini Bouquet", 'باقة صغيرة جبسوفيلا', 5.000, 20, 'flowers', '#FFFFFF', 'A cloud of tiny white flowers that fits any basket.', 'غيمة من الورد الأبيض الصغير تناسب أي سلة.'],
            ['accessories', 'Soft Knitted Scarf', 'شال صوف ناعم', 12.000, 12, 'scarf', '#C8553D', 'A warm knitted scarf in terracotta wool blend.', 'شال صوف محبوك دافئ بلون تيراكوتا.'],
            ['accessories', 'Scented Soy Candle', 'شمعة صويا معطرة', 7.500, 18, 'candle', '#E8D9C0', 'Amber and oud soy candle, 40 hours of burn time.', 'شمعة صويا بالعنبر والعود، تشتعل 40 ساعة.'],
        ];

        foreach ($products as [$cat, $name, $nameAr, $price, $stock, $shape, $color, $desc, $descAr]) {
            $slug = Str::slug($name);
            $product = Product::create([
                'category_id' => Category::where('slug', $cat)->value('id'),
                'name' => $name, 'name_ar' => $nameAr, 'slug' => $slug,
                'description' => $desc, 'description_ar' => $descAr,
                'price' => $price, 'stock' => $stock,
            ]);

            foreach ($this->photos('products', $slug) ?: Art::product($slug, $shape, $color, $name) as $i => $path) {
                $product->images()->create(['path' => $path, 'sort_order' => $i]);
            }
        }
    }

    private function baskets(): void
    {
        $types = [
            ['Wicker Baskets', 'سلال قش', 'wicker'],
            ['Wooden Boxes', 'صناديق خشب', 'wooden'],
            ['Gift Boxes', 'علب هدايا', 'gift-boxes'],
            ['Metal Baskets', 'سلال معدن', 'metal'],
        ];
        foreach ($types as $i => [$name, $nameAr, $slug]) {
            BasketType::create(['name' => $name, 'name_ar' => $nameAr, 'slug' => $slug, 'sort_order' => $i + 1]);
        }

        // [type, name, name_ar, size, colour name, min, max, price, stock, art kind, hex, description, description_ar]
        $baskets = [
            ['wicker', 'Petite Round Wicker', 'سلة قش دائرية صغيرة', 'small', 'Natural', 1, 4, 4.000, 20, 'wicker-round', '#C9A16B', 'A small hand-woven round basket, perfect for a sweet surprise.', 'سلة قش دائرية صغيرة منسوجة باليد، مثالية لمفاجأة لطيفة.'],
            ['wicker', 'Oval Picnic Basket', 'سلة نزهة بيضاوية', 'medium', 'Honey', 4, 9, 7.500, 15, 'wicker-handle', '#B98A4E', 'Oval willow basket with a tall handle and cotton lining.', 'سلة خيزران بيضاوية بمقبض عالي وبطانة قطنية.'],
            ['wicker', 'Grand Lidded Hamper', 'سلة هدايا كبيرة بغطاء', 'large', 'Walnut', 8, 14, 12.000, 8, 'wicker-hamper', '#8E6A43', 'A generous hamper with a hinged lid and leather clasp.', 'سلة كبيرة بغطاء ومشبك جلد، تتسع لهدية فخمة.'],
            ['wooden', 'Pine Crate', 'صندوق صنوبر', 'small', 'Pine', 2, 5, 5.500, 14, 'crate', '#D8B98B', 'A light pine crate with rustic iron nails.', 'صندوق صنوبر فاتح بمسامير حديد ريفية.'],
            ['wooden', 'Olive Wood Tray', 'صينية خشب زيتون', 'medium', 'Olive wood', 4, 8, 9.000, 10, 'tray', '#A47C52', 'Hand-carved olive wood tray the recipient will keep.', 'صينية من خشب الزيتون محفورة باليد يحتفظ فيها المستلم.'],
            ['wooden', 'Walnut Slide Box', 'صندوق جوز بغطاء منزلق', 'medium', 'Dark walnut', 3, 6, 10.000, 10, 'slide-box', '#6B4A33', 'A dark walnut box with an engraved sliding lid.', 'صندوق جوز غامق بغطاء منزلق محفور.'],
            ['gift-boxes', 'Kraft Gift Box', 'علبة هدايا كرافت', 'small', 'Kraft', 1, 4, 2.500, 30, 'kraft', '#C8A27A', 'Recycled kraft box with a cotton ribbon.', 'علبة كرافت معاد تدويرها مع شريطة قطن.'],
            ['gift-boxes', 'Blush Magnetic Box', 'علبة وردية مغناطيسية', 'medium', 'Blush', 3, 7, 4.500, 20, 'magnetic', '#E7B9A9', 'A soft blush box with a magnetic lid.', 'علبة بلون وردي هادئ بغطاء مغناطيسي.'],
            ['metal', 'White Mesh Basket', 'سلة شبك بيضاء', 'medium', 'White', 1, 6, 6.000, 15, 'wicker-round', '#EDEDEA', 'A white steel mesh basket with a leather handle.', 'سلة شبك معدنية بيضاء بمقبض جلد.'],
            ['metal', 'Gold Wire Basket', 'سلة سلك ذهبية', 'medium', 'Gold', 3, 8, 8.500, 12, 'wicker-round', '#C9A46A', 'A brass-gold wire basket, open and airy.', 'سلة من سلك ذهبي، مفتوحة وخفيفة.'],
            ['metal', 'Geometric Wire Basket', 'سلة سلك هندسية', 'large', 'Silver', 4, 10, 9.000, 10, 'wicker-round', '#B8B8B4', 'A geometric steel wire basket for a generous gift.', 'سلة سلك معدنية بشكل هندسي لهدية كريمة.'],
            ['gift-boxes', 'Noir Window Box', 'علبة سوداء بنافذة', 'large', 'Black & gold', 5, 10, 6.500, 12, 'window', '#2B2420', 'A black luxury box with a clear window and gold foil.', 'علبة سوداء فاخرة بنافذة شفافة وطباعة ذهبية.'],
        ];

        foreach ($baskets as [$type, $name, $nameAr, $size, $color, $min, $max, $price, $stock, $kind, $hex, $desc, $descAr]) {
            $slug = Str::slug($name);
            $basket = Basket::create([
                'basket_type_id' => BasketType::where('slug', $type)->value('id'),
                'name' => $name, 'name_ar' => $nameAr, 'slug' => $slug,
                'description' => $desc, 'description_ar' => $descAr,
                'size' => $size, 'color' => $color, 'min_items' => 1, 'max_items' => $max,   // any number of pieces, up to what the basket holds
                'price' => $price, 'stock' => $stock,
            ]);

            foreach ($this->photos('baskets', $slug) ?: Art::basket($slug, $kind, $hex, $name) as $i => $path) {
                $basket->images()->create(['path' => $path, 'sort_order' => $i]);
            }
        }
    }

    private function cards(): void
    {
        $categories = [
            ['Birthday', 'عيد ميلاد', 'birthday'],
            ['Love', 'حب', 'love'],
            ['Friends', 'أصدقاء', 'friends'],
            ['Thank You', 'شكر', 'thank-you'],
            ['Get Well Soon', 'سلامتك', 'get-well'],
            ['Congratulations', 'تهنئة', 'congratulations'],
            ['Formal', 'رسمي', 'formal'],
        ];
        foreach ($categories as $i => [$name, $nameAr, $slug]) {
            CardCategory::create(['name' => $name, 'name_ar' => $nameAr, 'slug' => $slug, 'sort_order' => $i + 1]);
        }

        // [category, name, name_ar, price, motif, paper, ink, accent, headline, headline_ar, layout, pattern, border, font]
        // The "design" is drawn and animated by public/js/card-render.js (the same engine as the AI designer).
        $cards = [
            ['birthday', 'Balloon Party', 'حفلة بالونات', 1.000, 'balloons', '#FFF8EF', '#2F2A44', '#E07A5F', 'Happy Birthday', 'عيد ميلاد سعيد', 'classic', 'dots', 'dots', 'sans'],
            ['birthday', 'Candle Wishes', 'أمنيات الشموع', 1.250, 'cake', '#FFF6EE', '#3B2418', '#D9736A', 'Make a Wish', 'تمنّى أمنية', 'classic', 'dots', 'wavy', 'script'],
            ['love', 'Beating Heart', 'قلب ينبض', 1.500, 'hearts', '#FBEDEA', '#5E1A1A', '#C0392B', 'With Love', 'بكل الحب', 'classic', 'stripes', 'wavy', 'script'],
            ['love', 'Blush Garden', 'حديقة وردية', 1.500, 'flowers', '#FBF3EE', '#4B2E25', '#D98B73', 'Only You', 'إلك وبس', 'corner', 'none', 'none', 'script'],
            ['friends', 'Coffee Date', 'موعد قهوة', 0.750, 'coffee', '#F5EDE3', '#3A2619', '#A0673F', 'Coffee Soon?', 'فنجان قهوة؟', 'frame', 'grain', 'double', 'serif'],
            ['friends', 'Little Sunshine', 'شمس صغيرة', 0.750, 'sun', '#FFF8E6', '#3B2A20', '#E9A23B', 'Hello Friend', 'أهلين يا صديقي', 'classic', 'none', 'wavy', 'sans'],
            ['thank-you', 'Little Gift', 'هدية صغيرة', 1.000, 'gift', '#FFFDF8', '#2B1D16', '#B8532F', 'Thank You', 'شكراً إلك', 'classic', 'dots', 'wavy', 'serif'],
            ['thank-you', 'Simple Leaves', 'أوراق بسيطة', 1.000, 'leaves', '#F1F4EC', '#24362A', '#6F8F72', 'Many Thanks', 'ألف شكر', 'corner', 'grain', 'none', 'serif'],
            ['get-well', 'Calm Leaves', 'أوراق هادئة', 1.000, 'leaves', '#EFF3EA', '#24362A', '#5E8C61', 'Get Well Soon', 'سلامتك', 'frame', 'none', 'double', 'serif'],
            ['get-well', 'Morning Sun', 'شمس الصباح', 1.000, 'sun', '#FFF8E6', '#3B2A20', '#E9A23B', 'Feel Better', 'ألف سلامة', 'classic', 'grain', 'wavy', 'script'],
            ['congratulations', 'Golden Stars', 'نجوم ذهبية', 1.250, 'stars', '#1C2541', '#F5EBD7', '#D9B26F', 'Congratulations', 'ألف مبروك', 'frame', 'grain', 'double', 'serif'],
            ['congratulations', 'Celebration', 'احتفال', 1.250, 'confetti', '#FFFDF8', '#2B1D16', '#B8532F', 'Well Done', 'أحسنت', 'classic', 'none', 'wavy', 'sans'],
            ['formal', 'Sea Breeze', 'نسمة بحر', 2.000, 'waves', '#F2F7F8', '#1E3440', '#4C8DA6', 'With Regards', 'مع التحية', 'classic', 'grain', 'double', 'serif'],
            ['formal', 'Ramadan Lanterns', 'فوانيس رمضان', 2.000, 'lanterns', '#1C2541', '#F5EBD7', '#D9B26F', 'Ramadan Kareem', 'رمضان كريم', 'arch', 'grain', 'double', 'serif'],
        ];

        foreach ($cards as [$cat, $name, $nameAr, $price, $motif, $paper, $ink, $accent, $headline, $headlineAr, $layout, $pattern, $border, $font]) {
            $slug = Str::slug($name);
            $card = CardDesign::create([
                'card_category_id' => CardCategory::where('slug', $cat)->value('id'),
                'name' => $name, 'name_ar' => $nameAr, 'slug' => $slug, 'price' => $price,
                'paper_color' => $paper, 'ink_color' => $ink,
                'design' => [
                    'paper' => $paper, 'ink' => $ink, 'accent' => $accent, 'motif' => $motif, 'layout' => $layout,
                    'pattern' => $pattern, 'border' => $border, 'font' => $font,
                    'headline' => $headline, 'headline_ar' => $headlineAr,
                ],
            ]);

            foreach (Art::card($slug, $motif, $paper, $ink, $accent, $headline) as $i => $path) {
                $card->images()->create(['path' => $path, 'sort_order' => $i]);
            }
        }
    }

    private function readyMade(): void
    {
        $p = fn (string $name) => Product::where('name', $name)->value('id');

        // [basket, name, name_ar, occasion, price, art kind, hex, peeking items, description, description_ar, products]
        $sets = [
            ['Oval Picnic Basket', 'The Morning Table', 'سفرة الصبح', 'breakfast', 21.000, 'wicker-handle', '#B98A4E',
                [['croissant', '#D9A15B'], ['bottle', '#F2A33A'], ['jar', '#B8323A'], ['cookies', '#C99A62']],
                'Warm croissants, strawberry jam, fresh orange juice and cookies — breakfast in bed, delivered.',
                'كرواسون دافئ، مربى فراولة، عصير برتقال طازج وكوكيز — فطور بالسرير لحد الباب.',
                ['Butter Croissant Duo' => 1, "Za'atar & Olive Oil Croissant" => 1, 'Homemade Strawberry Jam 300g' => 1, 'Fresh Orange Juice 500ml' => 1, 'Chocolate Chip Cookies (6)' => 1]],
            ['Petite Round Wicker', 'Sunday Brunch', 'برانش الجمعة', 'breakfast', 18.000, 'wicker-round', '#C9A16B',
                [['jar', '#D9962B'], ['croissant', '#B9924F'], ['bottle', '#9E1F3A']],
                'A smaller brunch: thyme honey, a za\'atar croissant, labneh and pomegranate juice.',
                'برانش صغير: عسل زعتر، كرواسون زعتر، لبنة وعصير رمان.',
                ["Za'atar & Olive Oil Croissant" => 1, 'Wild Thyme Honey 250g' => 1, 'Labneh Balls in Olive Oil' => 1, 'Pomegranate Juice 500ml' => 1]],
            ['Walnut Slide Box', 'Coffee Lovers', 'لعشاق القهوة', 'coffee', 31.000, 'slide-box', '#6B4A33',
                [['bag', '#2F3E2C'], ['bag', '#A8763E'], ['cup', '#E9E1D6'], ['bar', '#3B2418']],
                'Ethiopian beans, cardamom Arabic coffee, a handmade cup, cookies and dark chocolate.',
                'حبوب إثيوبية، قهوة عربية بالهيل، فنجان مصنوع باليد، كوكيز وشوكولاتة داكنة.',
                ['Ethiopian Single-Origin Beans 250g' => 1, 'Arabic Coffee with Cardamom 250g' => 1, 'Ceramic Espresso Cup' => 1, 'Chocolate Chip Cookies (6)' => 1, 'Dark Chocolate Bar 70%' => 1]],
            ['Grand Lidded Hamper', 'Get Well Soon', 'سلامتك', 'get-well', 47.000, 'wicker-hamper', '#8E6A43',
                [['flowers', '#F4F1EA'], ['fruit', '#F2A33A'], ['scarf', '#C8553D'], ['bottle', '#F4F1EA'], ['jar', '#D9962B']],
                'Citrus, fresh juice, milk, thyme honey, a soft scarf and white tulips — care in a basket.',
                'حمضيات، عصير طازج، حليب، عسل زعتر، شال ناعم وتوليب أبيض — اهتمام بسلة.',
                ['Citrus Mix 1kg' => 1, 'Fresh Orange Juice 500ml' => 2, 'Fresh Milk 1L' => 1, 'Wild Thyme Honey 250g' => 1, 'Soft Knitted Scarf' => 1, 'White Tulip Bunch' => 1, 'Red Apples (6)' => 1]],
            ['Blush Magnetic Box', 'Sweet on You', 'قلبي إلك', 'love', 25.000, 'magnetic', '#E7B9A9',
                [['flowers', '#B8323A'], ['box', '#2B1D16'], ['cake', '#F1DDB4']],
                'Seven red roses, salted caramel truffles and a creamy cheesecake slice.',
                'سبع وردات حمراء، ترافل كراميل مملح وشريحة تشيزكيك.',
                ['Red Rose Bouquet (7)' => 1, 'Salted Caramel Truffles (9)' => 1, 'New York Cheesecake Slice' => 1, 'Dark Chocolate Bar 70%' => 1]],
            ['Olive Wood Tray', 'Blessed Gathering', 'لمة الخير', 'ramadan', 30.000, 'tray', '#A47C52',
                [['dates', '#5A2E1C'], ['box', '#E8D9C0'], ['bag', '#A8763E'], ['candle', '#E8D9C0']],
                'Medjool dates, pistachio maamoul, Arabic coffee and an oud candle on an olive wood tray.',
                'تمر مجهول، معمول فستق، قهوة عربية وشمعة عود على صينية خشب زيتون.',
                ['Medjool Dates 500g' => 1, 'Pistachio Maamoul (8)' => 1, 'Arabic Coffee with Cardamom 250g' => 1, 'Scented Soy Candle' => 1]],
        ];

        foreach ($sets as [$basketName, $name, $nameAr, $occasion, $price, $kind, $hex, $peek, $desc, $descAr, $items]) {
            $slug = Str::slug($name);
            $set = ReadyMadeBasket::create([
                'name' => $name, 'name_ar' => $nameAr, 'slug' => $slug, 'occasion' => $occasion,
                'description' => $desc, 'description_ar' => $descAr, 'price' => $price,
                'recipients' => [   // the gift guide: who each basket suits
                    'the-morning-table' => ['mum', 'family', 'friend'], 'sunday-brunch' => ['friend', 'family', 'partner'],
                    'coffee-lovers' => ['colleague', 'friend', 'him'], 'get-well-soon' => ['mum', 'family', 'colleague'],
                    'sweet-on-you' => ['partner', 'her'], 'blessed-gathering' => ['family', 'mum', 'colleague'],
                ][$slug] ?? [],
            ]);

            // a ready-made basket is a package: its contents are a written list and it has its own stock
            $set->update([
                'stock' => 12,
                'contents' => collect($items)->map(fn ($quantity, $productName) => [
                    'name' => $productName,
                    'name_ar' => Product::find($p($productName))?->name_ar ?? '',
                    'quantity' => $quantity,
                ])->values()->all(),
            ]);

            foreach ($this->photos('ready-made', $slug) ?: Art::readyMade($slug, $kind, $hex, $peek, $name) as $i => $path) {
                $set->images()->create(['path' => $path, 'sort_order' => $i]);
            }
        }
    }
}
