<?php

namespace App\Services;

use App\Support\SvgDrawing;

/**
 * "Design with AI": the customer describes a card, AI returns a DESIGN
 * (palette, illustration, layout, pattern, border, font, headline, message).
 * Our own animated SVG illustrations draw it (resources/react/cards/renderCard.js),
 * so every card looks polished, moves, and costs nothing to render.
 */
class CardDesignerService
{
    public const MOTIFS = ['balloons', 'cake', 'hearts', 'flowers', 'lanterns', 'moon', 'stars', 'confetti', 'leaves', 'coffee', 'sun', 'gift', 'waves',
        'plane', 'car', 'graduation', 'baby', 'rings', 'music', 'home', 'football'];

    // What each drawing shows (told to the AI so it picks the right one).
    private const MOTIF_HINTS = [
        'plane' => 'an airplane flying (travel, trip, flight, pilot)', 'car' => 'a new car with a bow (car, driving licence)',
        'graduation' => 'a graduation cap and diploma', 'baby' => 'a baby onesie and a crib mobile (newborn)',
        'rings' => 'two wedding rings with a diamond (wedding, engagement)', 'music' => 'music notes (song, music lover)',
        'home' => 'a cosy house (new home, housewarming)', 'football' => 'a football (sport, champion)',
        'cake' => 'a birthday cake with candles', 'balloons' => 'party balloons', 'hearts' => 'a beating heart (love)',
        'flowers' => 'a bouquet of flowers', 'lanterns' => 'Ramadan lanterns and crescent', 'moon' => 'crescent moon and lanterns',
        'stars' => 'golden stars (success)', 'confetti' => 'falling confetti (general celebration)', 'leaves' => 'green leaves (get well, calm)',
        'coffee' => 'a cup of coffee', 'sun' => 'a smiling sun and clouds', 'gift' => 'a gift box (thank you, surprise)', 'waves' => 'sea waves (beach)',
    ];

    public const LAYOUTS = ['classic', 'arch', 'corner', 'frame'];

    public const PATTERNS = ['none', 'dots', 'grain', 'stripes'];

    public const BORDERS = ['wavy', 'double', 'dots', 'none'];

    public const FONTS = ['serif', 'script', 'sans'];

    // Words in the description -> illustration (English + Arabic).
    private const RULES = [
        'plane' => ['plane', 'airplane', 'aeroplane', 'flight', 'pilot', 'airport', 'travel', 'trip', 'طيارة', 'طياره', 'طائرة', 'طائره', 'طيار', 'مطار', 'سفر', 'رحلة', 'رحله'],
        'car' => [' car', 'new car', 'driving', 'licence', 'license', 'سيارة', 'سياره', 'رخصة', 'رخصه', 'سواقة'],
        'graduation' => ['graduat', 'diploma', 'degree', 'تخرج', 'تخرّج', 'شهادة', 'جامعة', 'توجيهي'],
        'baby' => ['baby', 'newborn', 'new born', 'مولود', 'مولودة', 'بيبي', 'رضيع', 'طفل جديد'],
        'rings' => ['wedding', 'engage', 'marriage', 'married', ' ring', 'rings', 'عرس', 'زفاف', 'خطوبة', 'خطوبه', 'خاتم', 'زواج', 'عريس', 'عروس'],
        'music' => ['music', 'song', 'guitar', 'piano', ' sing', 'singer', 'موسيقى', 'اغنية', 'أغنية', 'العود', 'غيتار', 'بيانو'],
        'home' => ['new home', 'house', 'housewarming', 'apartment', 'بيت', 'منزل', 'شقة', 'شقه', 'دار جديدة'],
        'football' => ['football', 'soccer', 'sport', 'champion', 'كرة قدم', 'كرة القدم', 'فوتبول', 'كورة', 'كوره', 'رياضة', 'ملعب', 'بطولة'],
        'cake' => ['birthday', 'bday', 'cake', 'candle', 'عيد ميلاد', 'ميلاد', 'كيك', 'شمع'],
        'balloons' => ['balloon', 'party', 'kids', 'بالون', 'بلالين', 'حفلة', 'أطفال', 'اطفال'],
        'hearts' => ['love', 'heart', 'romantic', 'valentine', 'anniversary', 'حب', 'قلب', 'رومانسي', 'ذكرى'],
        'flowers' => ['flower', 'rose', 'mother', 'mom', 'spring', 'floral', 'ورد', 'زهور', 'ورود', 'أم', 'ماما'],
        'lanterns' => ['ramadan', 'eid', 'lantern', 'night', 'moon', 'رمضان', 'عيد', 'فانوس', 'هلال', 'فوانيس'],
        'leaves' => ['get well', 'sick', 'health', 'calm', 'green', 'nature', 'سلامتك', 'شفاء', 'مريض', 'طبيعة', 'أخضر'],
        'stars' => ['congrat', 'graduat', 'success', 'star', 'promotion', 'تخرج', 'مبروك', 'نجاح', 'نجوم', 'ترقية'],
        'coffee' => ['coffee', 'morning', 'cafe', 'قهوة', 'صباح'],
        'sun' => ['sun', 'summer', 'bright', 'good morning', 'شمس', 'صيف'],
        'gift' => ['gift', 'surprise', 'present', 'thank', 'هدية', 'مفاجأة', 'شكر'],
        'waves' => ['sea', 'beach', 'aqaba', 'بحر', 'شاطئ', 'العقبة'],
        'confetti' => ['celebrat', 'new job', 'احتفال', 'وظيفة'],
    ];

    // Colour words -> [paper, ink, accent]
    private const COLOURS = [
        'navy' => ['#1C2541', '#F5EBD7', '#D9B26F'], 'كحلي' => ['#1C2541', '#F5EBD7', '#D9B26F'],
        'gold' => ['#FFFAF0', '#2B2118', '#C9A24D'], 'ذهبي' => ['#FFFAF0', '#2B2118', '#C9A24D'],
        'pink' => ['#FCEEF0', '#5A2A35', '#E07A93'], 'وردي' => ['#FCEEF0', '#5A2A35', '#E07A93'], 'زهري' => ['#FCEEF0', '#5A2A35', '#E07A93'],
        'red' => ['#FBEDEA', '#5E1A1A', '#C0392B'], 'أحمر' => ['#FBEDEA', '#5E1A1A', '#C0392B'], 'احمر' => ['#FBEDEA', '#5E1A1A', '#C0392B'],
        'green' => ['#EFF3EA', '#24362A', '#5E8C61'], 'أخضر' => ['#EFF3EA', '#24362A', '#5E8C61'], 'اخضر' => ['#EFF3EA', '#24362A', '#5E8C61'],
        'blue' => ['#EEF3F8', '#1E2E45', '#3F6F93'], 'أزرق' => ['#EEF3F8', '#1E2E45', '#3F6F93'], 'ازرق' => ['#EEF3F8', '#1E2E45', '#3F6F93'],
        'purple' => ['#F3EEF7', '#33213F', '#8E6BA8'], 'بنفسجي' => ['#F3EEF7', '#33213F', '#8E6BA8'],
        'black' => ['#151515', '#F4EFE8', '#C9A24D'], 'أسود' => ['#151515', '#F4EFE8', '#C9A24D'], 'اسود' => ['#151515', '#F4EFE8', '#C9A24D'],
        'yellow' => ['#FFF8E1', '#3B2A20', '#E0A422'], 'أصفر' => ['#FFF8E1', '#3B2A20', '#E0A422'],
        'terracotta' => ['#FBF4EF', '#3A231A', '#B8532F'], 'تيراكوتا' => ['#FBF4EF', '#3A231A', '#B8532F'],
    ];

    private const PALETTES = [
        'cake' => ['#FFF6EE', '#3B2418', '#D9736A'], 'balloons' => ['#FFF8EF', '#2F2A44', '#E07A5F'],
        'hearts' => ['#FBEDEA', '#5E1A1A', '#C0392B'], 'flowers' => ['#FBF3EE', '#4B2E25', '#D98B73'],
        'lanterns' => ['#1C2541', '#F5EBD7', '#D9B26F'], 'moon' => ['#1C2541', '#F5EBD7', '#D9B26F'],
        'leaves' => ['#F1F4EC', '#24362A', '#6F8F72'], 'stars' => ['#FFFBF2', '#2B2118', '#C9A24D'],
        'coffee' => ['#F5EDE3', '#3A2619', '#A0673F'], 'sun' => ['#FFF8E6', '#3B2A20', '#E9A23B'],
        'gift' => ['#FFFDF8', '#2B1D16', '#B8532F'], 'waves' => ['#F2F7F8', '#1E3440', '#4C8DA6'],
        'confetti' => ['#FFFDF8', '#2B1D16', '#B8532F'],
        'plane' => ['#EEF4F8', '#1E2E45', '#3F6F93'], 'car' => ['#FFF8F0', '#2B2118', '#C0392B'],
        'graduation' => ['#FFFBF2', '#1C2541', '#C9A24D'], 'baby' => ['#F3F7FB', '#2E3A4D', '#7FA6CF'],
        'rings' => ['#FFFCF7', '#2B2118', '#C9A24D'], 'music' => ['#F6F1FA', '#2E2140', '#8E6BA8'],
        'home' => ['#FBF4EF', '#3A231A', '#B8532F'], 'football' => ['#F0F6EE', '#1F3324', '#2F7D4A'],
    ];

    private const HEADLINES = [
        'cake' => ['Happy Birthday', 'عيد ميلاد سعيد'], 'balloons' => ['Let\'s Celebrate', 'يلا نحتفل'],
        'hearts' => ['With Love', 'بكل الحب'], 'flowers' => ['For You', 'إلك'],
        'lanterns' => ['Ramadan Kareem', 'رمضان كريم'], 'moon' => ['Blessed Nights', 'ليالي مباركة'],
        'leaves' => ['Get Well Soon', 'سلامتك'], 'stars' => ['Congratulations', 'ألف مبروك'],
        'coffee' => ['Good Morning', 'صباح الخير'], 'sun' => ['Sunny Days', 'أيام مشرقة'],
        'gift' => ['Thank You', 'شكراً إلك'], 'waves' => ['Bon Voyage', 'رحلة سعيدة'],
        'confetti' => ['Celebrate', 'احتفل'],
        'plane' => ['Fly High', 'رحلة سعيدة'], 'car' => ['Enjoy the Ride', 'مبروك السيارة'],
        'graduation' => ['Congrats, Grad', 'مبروك التخرج'], 'baby' => ['Welcome, Little One', 'أهلاً بالمولود'],
        'rings' => ['Happily Ever After', 'ألف مبروك'], 'music' => ['Keep Singing', 'على أنغام الفرح'],
        'home' => ['Home Sweet Home', 'مبارك البيت الجديد'], 'football' => ['Champion', 'يا بطل'],
    ];

    public function __construct(private GeminiService $gemini) {}

    public function design(string $description, ?string $message): array
    {
        $design = $this->askAi($description, $message) ?? $this->byRules($description);

        // If the customer names something we already draw ("a plane", "طيارة"), draw exactly that —
        // unless the AI drew the subject itself (a custom drawing is always the more faithful one).
        $named = $this->namedMotif($description);
        // A custom drawing only wins when the customer asked to SEE a specific thing (the AI's "subject");
        // for an occasion alone ("عيد ميلاد سعيد") our finished illustration is the better card.
        $custom = ($design['motif'] ?? '') === 'custom' && ! empty($design['subject'])
            && ! ($named && $this->showsOnly($design['subject'], $named));   // "a birthday cake" is our cake
        if ($named !== null && ! $custom) {
            $design['drawing'] = null;
            $design['motif'] = $named;
            if (in_array($design['layout'] ?? '', ['corner'], true) && ! in_array($named, ['flowers', 'leaves'], true)) {
                $design['layout'] = 'classic';
            }
        }

        if ($message !== null && $message !== '') {
            $design['message'] = $message;
        }

        return $design;
    }

    /**
     * Is this subject nothing more than our own drawing? "a red heart" is; "a cat holding a heart" is not:
     * there the heart is a detail, and the cat must stay on the card.
     */
    private function showsOnly(string $subject, string $motif): bool
    {
        // what comes after these words is a detail of the main subject ("a cake | with candles")
        $main = preg_split('/\b(?:with|holding|hugging|carrying|wearing|riding|eating|playing|sitting|sleeping|in|on|under|near|beside)\b/i', $subject)[0];

        foreach (preg_split('/\s*(?:,|&|\band\b)\s*/i', $main, -1, PREG_SPLIT_NO_EMPTY) as $part) {
            if (! str_contains(strtolower($part), rtrim($motif, 's'))) {
                return false;
            }
        }

        return trim($main) !== '';
    }

    private function askAi(string $description, ?string $message): ?array
    {
        if (! $this->gemini->isEnabled()) {
            return null;
        }

        // the card's words follow the customer's own language; Arabic is the shop's warm Jordanian voice, not formal Arabic
        $arabic = (bool) preg_match('/\p{Arabic}/u', $description);
        $voice = $arabic ? 'Arabic: warm, simple spoken Jordanian Arabic (not formal Arabic), written by the sender to one person'
                         : 'English: warm and simple, written by the sender to one person';

        $prompt = $this->prompt($description, $message, $voice);

        $started = microtime(true);
        $answer = $this->gemini->json($prompt, 0.7, config('services.gemini.drawing_models', []), 15);
        if (! $answer) {
            return null;
        }
        $answer = $this->redrawIfBroken($answer, $description, $started);

        $design = $this->clean($answer);
        if ($design['headline'] === '') {   // a card always has its short wish on top
            $design['headline'] = self::HEADLINES[$design['motif']][$arabic ? 1 : 0] ?? ($arabic ? 'إلك' : 'For You');
        }

        return $design;
    }

    private function prompt(string $description, ?string $message, string $voice): string
    {
        return "You are the art director and illustrator of a premium gift shop. Design an animated greeting card.\n"
            . "Customer description (may be Arabic or English): \"{$description}\"\n"
            . ($message ? "Message the customer wants on the card: \"{$message}\"\n" : "Write a short warm message (max 22 words) in {$voice}.\n")
            . "Headline and message language: {$voice}.\n"
            . "STEP 1 — subject: write in English exactly what the customer asked to SEE on the card (e.g. \"a red teddy bear\"), or null if they only described a mood/occasion.\n"
            . 'STEP 2 — motif: our ready drawings are ' . json_encode(self::MOTIF_HINTS, JSON_UNESCAPED_UNICODE) . ".\n"
            . 'They are finished illustrations, so PREFER one whenever the main subject or occasion is one of them (birthday = cake, Ramadan = lanterns, love = hearts). '
            . 'Use one of those keys ONLY if that drawing shows the same subject. If the subject is anything else (an animal, a toy, an object, a person, a place…), '
            . 'set motif to "custom" and draw it yourself in "drawing". Never replace the subject with a different symbol (a bear is NOT a heart). '
            . "When one of our drawings is only a detail (a cat holding a heart), the subject is the whole scene: use \"custom\" and draw all of it, the cat and the heart.\n"
            . 'STEP 3 — drawing (only when motif is "custom"): SVG shape elements only (g, circle, ellipse, rect, path, polygon, line), NO <svg> wrapper, '
            . 'no text, no gradients, no style attributes. Centre the drawing on 0,0 and keep every point inside -120..120. '
            . 'A charming, detailed flat illustration of the subject that FILLS the -120..120 box (it should be about 220 units tall or wide), '
            . '25 to 70 shapes: build the body from overlapping ellipses/paths, add a lighter and a darker tone of the main colour for depth, '
            . 'and small details (eyes with a white highlight, nose, mouth, ears, paws, patterns) so it reads at a glance. Fill and stroke colours as #hex. '
            . "Use the colours the customer named for the subject (a red bear is red). Make it clearly recognisable.\n"
            . 'Return JSON only: {"subject": "...", "paper": "#hex background", "ink": "#hex text colour with strong contrast on the paper", "accent": "#hex", '
            . '"motif": "a key above or custom", "drawing": "<g>…</g> or null"'
            . ', "layout": one of ' . json_encode(self::LAYOUTS)
            . ', "pattern": one of ' . json_encode(self::PATTERNS)
            . ', "border": one of ' . json_encode(self::BORDERS)
            . ', "font": one of ' . json_encode(self::FONTS)
            . ', "headline": "max 3 words, same language as the customer", "message": "the card message"}. '
            . 'Follow the colours and occasion the customer asked for; keep the paper light and calm unless they asked for a dark card, so the drawing stands out. '
            . 'Never write the name of the object as the headline instead of drawing it: the drawing shows it, the headline is a short warm wish.';
    }

    // The AI chose to draw the subject but the drawing was unusable: ask once more, for the drawing alone —
    // only when the first answer came quickly, so the customer never waits much more than ~25 seconds in all.
    private function redrawIfBroken(array $answer, string $description, float $started): array
    {
        if (($answer['motif'] ?? '') === 'custom' && ! SvgDrawing::clean($answer['drawing'] ?? null)
            && microtime(true) - $started < 10) {
            $subject = is_string($answer['subject'] ?? null) ? $answer['subject'] : $description;
            $retry = $this->gemini->json(
                'Draw "' . $subject . '" as a charming flat illustration for a greeting card. '
                . 'SVG shape elements only (g, circle, ellipse, rect, path, polygon, line), no <svg> wrapper, no text, no style attributes, '
                . 'fill/stroke as #hex, centred on 0,0, filling the -120..120 box, 25 to 70 shapes with a lighter and darker tone for depth and small details (eyes with highlights…), clearly recognisable. '
                . 'Return JSON only: {"drawing": "<g>…</g>"}',
                0.5,
                config('services.gemini.drawing_models', []),
                15
            );
            $answer['drawing'] = $retry['drawing'] ?? null;
        }

        return $answer;
    }

    private function byRules(string $description): array
    {
        $text = mb_strtolower($description);
        $motif = $this->namedMotif($description) ?? 'confetti';

        [$paper, $ink, $accent] = self::PALETTES[$motif];
        foreach (self::COLOURS as $word => $palette) {
            if (str_contains($text, $word)) {
                [$paper, $ink, $accent] = $palette;
                break;
            }
        }

        $arabic = (bool) preg_match('/\p{Arabic}/u', $description);
        $elegant = preg_match('/elegant|minimal|classic|luxury|أنيق|فخم|بسيط|كلاسيك/u', $text);
        $playful = preg_match('/fun|kids|playful|cute|colorful|مرح|أطفال|ملون|كيوت/u', $text);

        return [
            'paper' => $paper,
            'ink' => $ink,
            'accent' => $accent,
            'motif' => $motif,
            'layout' => in_array($motif, ['flowers', 'leaves'], true) ? 'corner' : ($elegant ? 'frame' : ($motif === 'lanterns' ? 'arch' : 'classic')),
            'pattern' => $playful ? 'dots' : ($elegant ? 'grain' : 'none'),
            'border' => $elegant || $motif === 'lanterns' ? 'double' : ($playful ? 'dots' : 'wavy'),
            'font' => in_array($motif, ['hearts', 'flowers', 'cake'], true) || $playful ? 'script' : 'serif',
            'headline' => self::HEADLINES[$motif][$arabic ? 1 : 0],
            'message' => '',
        ];
    }

    /**
     * First drawing whose words appear in the description (object words are checked first).
     * Whole words only: "عيد" must not fire inside "سعيد", "ورد" inside "وردي" (pink), "mom" inside "moment".
     * Arabic words may carry a leading و / ب / ل / ال and a trailing ة / ه / ات / ي of their own word.
     */
    private function namedMotif(string $description): ?string
    {
        $text = ' ' . mb_strtolower($description) . ' ';
        foreach (self::RULES as $name => $words) {
            foreach ($words as $word) {
                $word = trim($word);
                $quoted = preg_quote($word, '/');
                // a word ends at anything that is not a letter or a mark: "التخرج،" and "ميلاد؟" are whole words
                // (the Arabic comma and question mark belong to the Arabic script, so \p{Arabic} wrongly saw them as letters)
                $pattern = preg_match('/\p{Arabic}/u', $word)
                    ? '/(?<![\p{L}\p{M}])(?:و|ب|ل|ف)?(?:ال)?' . $quoted . '(?:ة|ه|ات|ين|ون)?(?![\p{L}\p{M}])/u'
                    : (in_array($word, ['graduat', 'congrat', 'engage', 'celebrat'], true)
                        ? '/\b' . $quoted . '/u'                    // a stem: "graduat" finds "graduation"
                        : '/\b' . $quoted . '(?:s|es)?\b/u');      // a whole word: "mom" is not in "moment"
                if (preg_match($pattern, $text)) {
                    return $name;
                }
            }
        }

        return null;
    }

    /** How far apart two #hex colours are for reading (1 = the same, 21 = black on white), the WCAG formula. */
    private static function contrast(string $a, string $b): float
    {
        $light = function (string $hex): float {
            $rgb = array_map(fn ($part) => hexdec($part) / 255, str_split(ltrim($hex, '#'), 2));
            $rgb = array_map(fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $rgb);

            return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
        };
        [$x, $y] = [$light($a), $light($b)];

        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    // Never trust AI output blindly: keep only valid values.
    private function clean(array $answer): array
    {
        $hex = fn ($value, $default) => is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $default;
        $pick = fn ($value, array $allowed, $default) => in_array($value, $allowed, true) ? $value : $default;

        // the AI's own drawing of the subject, rebuilt shape by shape (anything unsafe is dropped)
        $drawing = ($answer['motif'] ?? '') === 'custom' ? SvgDrawing::clean($answer['drawing'] ?? null) : null;
        $motif = $drawing ? 'custom' : $pick($answer['motif'] ?? '', self::MOTIFS, 'confetti');

        $paper = $hex($answer['paper'] ?? null, '#FFFDF8');
        $ink = $hex($answer['ink'] ?? null, '#2B1D16');
        // the message must be readable: below 4.5:1 (the WCAG level for text) the ink becomes the house dark or light ink
        if (self::contrast($paper, $ink) < 4.5) {
            $ink = self::contrast($paper, '#2B1D16') >= self::contrast($paper, '#F5EBD7') ? '#2B1D16' : '#F5EBD7';
        }

        return [
            'paper' => $paper,
            'ink' => $ink,
            'accent' => $hex($answer['accent'] ?? null, '#B8532F'),
            'motif' => $motif,
            'drawing' => $drawing,
            'layout' => $pick($answer['layout'] ?? '', self::LAYOUTS, 'classic'),
            'pattern' => $pick($answer['pattern'] ?? '', self::PATTERNS, 'none'),
            'border' => $pick($answer['border'] ?? '', self::BORDERS, 'wavy'),
            'font' => $pick($answer['font'] ?? '', self::FONTS, 'serif'),
            'headline' => mb_substr(strip_tags((string) ($answer['headline'] ?? '')), 0, 40),
            'message' => mb_substr(strip_tags((string) ($answer['message'] ?? '')), 0, 400),
            'subject' => is_string($answer['subject'] ?? null) && strtolower(trim($answer['subject'])) !== 'null' ? mb_substr(strip_tags($answer['subject']), 0, 80) : null,
        ];
    }
}
