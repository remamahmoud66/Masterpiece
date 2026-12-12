<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\File;

/**
 * Draws clean SVG still-life pictures for the demo catalogue:
 * view 1 = the whole item, view 2 = a close-up of the SAME item.
 * Real photos can replace them later from the admin panel.
 */
class Art
{
    public const DIR = 'images/catalog';

    // ---------- public API ----------

    public static function product(string $slug, string $shape, string $color, string $label): array
    {
        $inner = self::shape($shape, $color, 400, 420, 1.0);
        self::cutout('products', $slug, $inner, '170 170 460 460');

        return self::write('products', $slug, $inner, '#F6EFE7', $label);
    }

    public static function basket(string $slug, string $kind, string $color, string $label): array
    {
        $inner = self::container($kind, $color, 400, 470, 1.0, []);
        self::cutout('baskets', $slug, $inner, '130 130 540 540');

        return self::write('baskets', $slug, $inner, '#F3ECE3', $label);
    }

    // Transparent version (no background) used by the home page animations.
    private static function cutout(string $folder, string $slug, string $inner, string $box): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . $box . '">'
            . '<defs><linearGradient id="gloss" x1="0" x2="1"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".45" stop-color="#fff" stop-opacity=".35"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient></defs>'
            . $inner . '</svg>';
        File::ensureDirectoryExists(public_path(self::DIR . "/{$folder}"));
        File::put(public_path(self::DIR . "/{$folder}/{$slug}-cut.svg"), $svg);
    }

    /** $contents = list of [shape, color] drawn peeking out of the basket. */
    public static function readyMade(string $slug, string $kind, string $color, array $contents, string $label): array
    {
        $inner = self::container($kind, $color, 400, 500, 1.0, $contents);
        $inner .= self::ribbon(400, 500);

        return self::write('ready-made', $slug, $inner, '#F4E9DF', $label);
    }

    public static function card(string $slug, string $motif, string $paper, string $ink, string $accent, string $headline): array
    {
        $paths = [];
        foreach ([1, 2] as $view) {
            $svg = self::cardSvg($motif, $paper, $ink, $accent, $headline, $view === 2);
            $paths[] = self::save('cards', $slug, $view, $svg);
        }

        return $paths;
    }

    // ---------- writing ----------

    private static function write(string $folder, string $slug, string $inner, string $bg, string $label): array
    {
        $views = [
            1 => '0 0 800 800',
            2 => '170 170 460 460', // close-up of the same drawing
        ];

        $paths = [];
        foreach ($views as $view => $box) {
            $tone = $view === 1 ? $bg : self::shade($bg, -6);
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . $box . '" width="800" height="800">'
                . '<defs>'
                . '<radialGradient id="light" cx="35%" cy="25%" r="80%"><stop offset="0" stop-color="#fff" stop-opacity=".75"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient>'
                . '<linearGradient id="gloss" x1="0" x2="1"><stop offset="0" stop-color="#fff" stop-opacity=".0"/><stop offset=".45" stop-color="#fff" stop-opacity=".35"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>'
                . '<filter id="soft" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur stdDeviation="14"/></filter>'
                . '</defs>'
                . '<rect x="-100" y="-100" width="1000" height="1000" fill="' . $tone . '"/>'
                . '<rect x="-100" y="-100" width="1000" height="1000" fill="url(#light)"/>'
                . '<ellipse cx="400" cy="640" rx="230" ry="34" fill="#3b2a20" opacity=".14" filter="url(#soft)"/>'
                . $inner
                . ($view === 1 ? '<text x="400" y="742" text-anchor="middle" font-family="Georgia, serif" font-size="22" letter-spacing="4" fill="#8a6f60">'
                    . htmlspecialchars(mb_strtoupper($label), ENT_XML1) . '</text>' : '')
                . '</svg>';
            $paths[] = self::save($folder, $slug, $view, $svg);
        }

        return $paths;
    }

    private static function save(string $folder, string $slug, int $view, string $svg): string
    {
        $relative = self::DIR . "/{$folder}/{$slug}-{$view}.svg";
        File::ensureDirectoryExists(public_path(self::DIR . "/{$folder}"));
        File::put(public_path($relative), $svg);

        return $relative;
    }

    private static function shade(string $hex, int $percent): string
    {
        $hex = ltrim($hex, '#');
        $rgb = array_map('hexdec', str_split($hex, 2));
        foreach ($rgb as &$c) {
            $c = max(0, min(255, (int) round($c + 255 * $percent / 100)));
        }

        return sprintf('#%02x%02x%02x', ...$rgb);
    }

    // ---------- product shapes (centre x,y; scale s) ----------

    private static function shape(string $shape, string $c, float $x, float $y, float $s): string
    {
        $d = self::shade($c, -14);
        $l = self::shade($c, 14);
        $g = '<g transform="translate(' . $x . ' ' . $y . ') scale(' . $s . ')">';

        $body = match ($shape) {
            'croissant' => '<path d="M-190 40 C-170 -60 -80 -120 0 -120 C80 -120 170 -60 190 40 C150 10 120 0 90 20 C60 -10 30 -20 0 -20 C-30 -20 -60 -10 -90 20 C-120 0 -150 10 -190 40Z" fill="' . $c . '"/>'
                . '<path d="M-90 20 C-80 -40 -50 -90 -20 -110 M0 -20 C0 -60 0 -100 0 -120 M90 20 C80 -40 50 -90 20 -110" stroke="' . $d . '" stroke-width="10" fill="none" stroke-linecap="round"/>'
                . '<path d="M-120 -40 C-60 -100 60 -100 120 -40" stroke="' . $l . '" stroke-width="12" fill="none" opacity=".6" stroke-linecap="round"/>',
            'jar' => '<rect x="-110" y="-150" width="220" height="40" rx="10" fill="' . $d . '"/>'
                . '<rect x="-130" y="-115" width="260" height="290" rx="50" fill="' . $c . '"/>'
                . '<rect x="-95" y="-20" width="190" height="110" rx="8" fill="#FFF8EE"/>'
                . '<line x1="-60" y1="20" x2="60" y2="20" stroke="' . $d . '" stroke-width="6"/><line x1="-40" y1="50" x2="40" y2="50" stroke="' . $d . '" stroke-width="4" opacity=".6"/>'
                . '<rect x="-110" y="-95" width="26" height="240" rx="13" fill="url(#gloss)"/>',
            'bag' => '<path d="M-130 -170 L130 -170 L150 180 L-150 180Z" fill="' . $c . '"/>'
                . '<path d="M-130 -170 L130 -170 L120 -130 L-120 -130Z" fill="' . $d . '"/>'
                . '<rect x="-80" y="-40" width="160" height="120" rx="6" fill="#FFF8EE"/>'
                . '<circle cx="0" cy="10" r="26" fill="none" stroke="' . $d . '" stroke-width="6"/><path d="M0 -14 C-12 0 12 20 0 34" stroke="' . $d . '" stroke-width="5" fill="none"/>',
            'bottle' => '<rect x="-34" y="-230" width="68" height="40" rx="8" fill="' . $d . '"/>'
                . '<path d="M-34 -190 L34 -190 L34 -140 C110 -110 110 -80 110 -40 L110 170 Q110 190 90 190 L-90 190 Q-110 190 -110 170 L-110 -40 C-110 -80 -110 -110 -34 -140Z" fill="' . $c . '"/>'
                . '<rect x="-110" y="0" width="220" height="110" fill="#FFF8EE"/>'
                . '<line x1="-60" y1="45" x2="60" y2="45" stroke="' . $d . '" stroke-width="6"/><line x1="-40" y1="72" x2="40" y2="72" stroke="' . $d . '" stroke-width="4" opacity=".6"/>'
                . '<rect x="-90" y="-60" width="22" height="230" rx="11" fill="url(#gloss)"/>',
            'cake' => '<path d="M-170 60 L170 -10 L170 130 L-170 170Z" fill="' . $d . '"/>'
                . '<path d="M-170 60 L170 -10 L170 30 L-170 100Z" fill="' . $l . '"/>'
                . '<path d="M-170 100 L170 30 L170 60 L-170 130Z" fill="' . $c . '"/>'
                . '<path d="M-170 60 L170 -10 L110 -40 L-200 40Z" fill="#FFF5EA"/>'
                . '<circle cx="80" cy="-30" r="22" fill="#C8553D"/><path d="M80 -52 C84 -64 92 -70 100 -72" stroke="#4E6B3A" stroke-width="5" fill="none"/>',
            'cookies' => '<circle cx="-80" cy="40" r="110" fill="' . $c . '"/><circle cx="90" cy="0" r="100" fill="' . $l . '"/>'
                . '<circle cx="-110" cy="10" r="14" fill="#3B2418"/><circle cx="-50" cy="70" r="12" fill="#3B2418"/><circle cx="-60" cy="0" r="9" fill="#3B2418"/><circle cx="-120" cy="80" r="10" fill="#3B2418"/>'
                . '<circle cx="60" cy="-30" r="12" fill="#3B2418"/><circle cx="120" cy="20" r="13" fill="#3B2418"/><circle cx="90" cy="-60" r="9" fill="#3B2418"/>',
            'box' => '<rect x="-170" y="-90" width="340" height="250" rx="10" fill="' . $c . '"/>'
                . '<rect x="-185" y="-130" width="370" height="60" rx="10" fill="' . $d . '"/>'
                . '<rect x="-22" y="-130" width="44" height="290" fill="#C8553D"/>'
                . '<path d="M0 -130 C-60 -200 -110 -160 -60 -130 M0 -130 C60 -200 110 -160 60 -130" stroke="#C8553D" stroke-width="16" fill="none" stroke-linecap="round"/>',
            'bar' => '<rect x="-190" y="-80" width="380" height="180" rx="12" fill="' . $c . '" transform="rotate(-8)"/>'
                . '<rect x="-190" y="-80" width="200" height="180" rx="12" fill="#FFF8EE" transform="rotate(-8)"/>'
                . '<line x1="-150" y1="0" x2="-30" y2="-17" stroke="' . $d . '" stroke-width="7"/>',
            'fruit' => '<circle cx="-90" cy="40" r="100" fill="' . $c . '"/><circle cx="90" cy="50" r="95" fill="' . $l . '"/><circle cx="0" cy="-60" r="95" fill="' . $d . '"/>'
                . '<path d="M0 -155 C10 -185 30 -195 55 -200" stroke="#4E6B3A" stroke-width="10" fill="none" stroke-linecap="round"/>'
                . '<path d="M30 -175 C60 -210 110 -200 120 -180 C90 -165 55 -165 30 -175Z" fill="#7D9A6C"/>'
                . '<circle cx="-120" cy="10" r="18" fill="#fff" opacity=".35"/><circle cx="-30" cy="-90" r="16" fill="#fff" opacity=".35"/>',
            'dates' => '<ellipse cx="0" cy="80" rx="200" ry="70" fill="#E9DCCB"/>'
                . implode('', array_map(fn ($p) => '<ellipse cx="' . $p[0] . '" cy="' . $p[1] . '" rx="46" ry="26" fill="' . $c . '" transform="rotate(' . $p[2] . ' ' . $p[0] . ' ' . $p[1] . ')"/>',
                    [[-110, 60, 20], [-40, 40, -10], [40, 60, 15], [110, 50, -20], [-70, 100, 5], [10, 100, -5], [90, 95, 10], [-20, 10, 30], [60, 15, -25]])),
            'flowers' => '<path d="M-20 200 L-60 -40 M0 200 L0 -80 M20 200 L70 -50 M-10 200 L-110 -10 M10 200 L120 0" stroke="#5C7A4A" stroke-width="10" fill="none" stroke-linecap="round"/>'
                . '<path d="M-60 200 L60 200 L80 120 L-80 120Z" fill="#E9DCCB"/>'
                . implode('', array_map(fn ($p) => '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="' . $p[2] . '" fill="' . $c . '"/><circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="' . ($p[2] * .45) . '" fill="' . $d . '"/>',
                    [[-60, -60, 48], [0, -110, 52], [70, -70, 46], [-110, -20, 40], [120, -20, 40]])),
            'scarf' => '<path d="M-180 -60 C-100 -120 0 -20 80 -80 C140 -120 180 -90 190 -60 L170 120 C120 80 60 160 -20 100 C-90 50 -150 140 -190 110Z" fill="' . $c . '"/>'
                . '<path d="M-160 -20 C-90 -70 0 20 80 -30 M-170 40 C-100 0 -10 90 70 30" stroke="' . $l . '" stroke-width="10" fill="none"/>'
                . '<path d="M170 120 l-6 40 M150 115 l-8 40 M130 110 l-8 38" stroke="' . $d . '" stroke-width="6" stroke-linecap="round"/>',
            'candle' => '<rect x="-120" y="-60" width="240" height="240" rx="24" fill="' . $c . '"/>'
                . '<ellipse cx="0" cy="-60" rx="120" ry="26" fill="' . $l . '"/>'
                . '<line x1="0" y1="-62" x2="0" y2="-100" stroke="#3B2418" stroke-width="6"/>'
                . '<path d="M0 -175 C30 -140 22 -110 0 -100 C-22 -110 -30 -140 0 -175Z" fill="#F2B544"/>'
                . '<rect x="-80" y="30" width="160" height="70" rx="6" fill="#FFF8EE"/>',
            'cup' => '<path d="M-150 -60 L150 -60 L120 130 Q115 160 85 160 L-85 160 Q-115 160 -120 130Z" fill="' . $c . '"/>'
                . '<path d="M150 -20 C230 -20 230 90 140 90" stroke="' . $c . '" stroke-width="26" fill="none"/>'
                . '<ellipse cx="0" cy="-60" rx="150" ry="28" fill="' . $d . '"/><ellipse cx="0" cy="-58" rx="128" ry="20" fill="#5A3A28"/>'
                . '<ellipse cx="0" cy="175" rx="210" ry="26" fill="' . $l . '"/>',
            default => '<circle r="160" fill="' . $c . '"/>',
        };

        return $g . $body . '</g>';
    }

    // ---------- baskets & boxes ----------

    private static function container(string $kind, string $c, float $x, float $y, float $s, array $contents): string
    {
        $d = self::shade($c, -16);
        $l = self::shade($c, 12);
        $out = '<g transform="translate(' . $x . ' ' . $y . ') scale(' . $s . ')">';

        // Items peeking out of the basket (drawn first = behind the front wall).
        $spots = [[-120, -120, .55], [20, -150, .6], [140, -110, .5], [-30, -90, .5], [90, -60, .45]];
        foreach ($contents as $i => [$shape, $color]) {
            if (! isset($spots[$i])) {
                break;
            }
            [$px, $py, $ps] = $spots[$i];
            $out .= self::shape($shape, $color, $px, $py, $ps);
        }

        $weave = '';
        if (str_starts_with($kind, 'wicker')) {
            for ($row = 0; $row < 6; $row++) {
                $yy = -50 + $row * 34;
                $weave .= '<path d="M-220 ' . $yy . ' Q-110 ' . ($yy + 14) . ' 0 ' . $yy . ' T220 ' . $yy . '" stroke="' . $d . '" stroke-width="7" fill="none" opacity=".55"/>';
            }
            for ($col = -5; $col <= 5; $col++) {
                $weave .= '<line x1="' . ($col * 38) . '" y1="-60" x2="' . ($col * 34) . '" y2="150" stroke="' . $l . '" stroke-width="5" opacity=".5"/>';
            }
        }

        $out .= match ($kind) {
            'wicker-round' => '<path d="M-200 -60 L200 -60 L160 150 Q150 170 120 170 L-120 170 Q-150 170 -160 150Z" fill="' . $c . '"/>' . $weave
                . '<rect x="-215" y="-80" width="430" height="34" rx="17" fill="' . $d . '"/>',
            'wicker-handle' => '<path d="M-170 -60 C-170 -330 170 -330 170 -60" stroke="' . $d . '" stroke-width="26" fill="none"/>'
                . '<path d="M-230 -60 L230 -60 L190 150 Q180 175 150 175 L-150 175 Q-180 175 -190 150Z" fill="' . $c . '"/>' . $weave
                . '<rect x="-245" y="-82" width="490" height="36" rx="18" fill="' . $d . '"/>',
            'wicker-hamper' => '<path d="M-250 -150 L250 -150 L235 -95 L-235 -95Z" fill="' . $d . '" opacity=".9"/>'
                . '<rect x="-240" y="-70" width="480" height="240" rx="18" fill="' . $c . '"/>' . $weave
                . '<rect x="-255" y="-92" width="510" height="38" rx="12" fill="' . $d . '"/>'
                . '<rect x="-30" y="0" width="60" height="44" rx="6" fill="#6B4A33"/>',
            'crate' => '<rect x="-230" y="-70" width="460" height="230" rx="6" fill="' . $c . '"/>'
                . '<line x1="-230" y1="5" x2="230" y2="5" stroke="' . $d . '" stroke-width="6"/><line x1="-230" y1="80" x2="230" y2="80" stroke="' . $d . '" stroke-width="6"/>'
                . '<rect x="-230" y="-70" width="34" height="230" fill="' . $d . '"/><rect x="196" y="-70" width="34" height="230" fill="' . $d . '"/>'
                . '<circle cx="-213" cy="-40" r="5" fill="#3B2418"/><circle cx="213" cy="-40" r="5" fill="#3B2418"/><circle cx="-213" cy="130" r="5" fill="#3B2418"/><circle cx="213" cy="130" r="5" fill="#3B2418"/>',
            'tray' => '<path d="M-250 20 L250 20 L230 150 L-230 150Z" fill="' . $c . '"/>'
                . '<path d="M-250 20 L250 20 L240 -10 L-240 -10Z" fill="' . $l . '"/>'
                . '<path d="M-200 60 Q0 80 200 60 M-190 105 Q0 125 190 105" stroke="' . $d . '" stroke-width="5" fill="none" opacity=".6"/>',
            'slide-box' => '<rect x="-220" y="-80" width="440" height="240" rx="8" fill="' . $c . '"/>'
                . '<rect x="-220" y="-80" width="440" height="40" fill="' . $l . '"/>'
                . '<path d="M-200 0 Q0 30 200 0 M-200 60 Q0 90 200 60 M-200 120 Q0 140 200 120" stroke="' . $d . '" stroke-width="5" fill="none" opacity=".55"/>'
                . '<text x="0" y="40" text-anchor="middle" font-family="Georgia, serif" font-size="34" fill="' . $d . '" opacity=".8">SALLA</text>',
            'kraft' => '<rect x="-200" y="-60" width="400" height="220" rx="6" fill="' . $c . '"/>'
                . '<rect x="-212" y="-95" width="424" height="56" rx="6" fill="' . $d . '"/>'
                . '<rect x="-14" y="-95" width="28" height="255" fill="#FFF8EE"/>',
            'magnetic' => '<rect x="-220" y="-70" width="440" height="230" rx="10" fill="' . $c . '"/>'
                . '<path d="M-220 -70 L220 -70 L170 -200 L-270 -200Z" fill="' . $l . '"/>'
                . '<rect x="-160" y="-20" width="320" height="10" rx="5" fill="#fff" opacity=".45"/>',
            'window' => '<rect x="-230" y="-80" width="460" height="240" rx="10" fill="' . $c . '"/>'
                . '<rect x="-150" y="-40" width="300" height="140" rx="70" fill="#fff" opacity=".18" stroke="' . $l . '" stroke-width="6"/>'
                . '<text x="0" y="45" text-anchor="middle" font-family="Georgia, serif" font-size="30" fill="#E6C98F" letter-spacing="6">SALLA</text>',
            default => '<rect x="-200" y="-60" width="400" height="220" rx="10" fill="' . $c . '"/>',
        };

        // A transparent wrap over ready-made gifts.
        if ($contents) {
            $out .= '<path d="M-250 175 C-280 20 -230 -250 -60 -300 C40 -330 200 -280 250 -120 C280 -20 270 100 250 175Z" fill="#ffffff" opacity=".16" stroke="#ffffff" stroke-opacity=".55" stroke-width="4"/>'
                . '<path d="M-200 100 C-230 -50 -170 -200 -80 -250" stroke="#fff" stroke-opacity=".7" stroke-width="10" fill="none" stroke-linecap="round"/>';
        }

        return $out . '</g>';
    }

    private static function ribbon(float $x, float $y): string
    {
        return '<g transform="translate(' . $x . ' ' . ($y - 285) . ')">'
            . '<path d="M0 0 C-70 -70 -120 -20 -70 15 C-40 30 -15 15 0 0Z" fill="#C8553D"/>'
            . '<path d="M0 0 C70 -70 120 -20 70 15 C40 30 15 15 0 0Z" fill="#B4472F"/>'
            . '<path d="M-6 6 L-40 90 M6 6 L45 85" stroke="#C8553D" stroke-width="16" stroke-linecap="round"/>'
            . '<circle r="16" fill="#9E3C27"/></g>';
    }

    // ---------- greeting cards ----------

    private static function cardSvg(string $motif, string $paper, string $ink, string $accent, string $headline, bool $angled): string
    {
        $border = '<path d="' . self::wavyRect(70, 70, 660, 460, 18) . '" fill="none" stroke="' . $accent . '" stroke-width="12"/>';
        // Art + headline sit in the top half, the bottom half stays free for the customer's message.
        $art = '<g transform="translate(0 -50)">' . self::motif($motif, $accent, $ink) . '</g>';

        $card = '<g' . ($angled ? ' transform="rotate(-6 400 300)"' : '') . '>'
            . '<rect x="40" y="40" width="720" height="520" rx="8" fill="' . $paper . '"/>'
            . $border . $art
            . '<text x="400" y="262" text-anchor="middle" font-family="Georgia, serif" font-style="italic" font-size="52" fill="' . $ink . '">'
            . htmlspecialchars($headline, ENT_XML1) . '</text>'
            . '<line x1="340" y1="292" x2="460" y2="292" stroke="' . $accent . '" stroke-width="3"/>'
            . '</g>';

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600" width="800" height="600">'
            . '<rect width="800" height="600" fill="' . ($angled ? '#EFE4D8' : '#F6EFE7') . '"/>'
            . '<rect x="52" y="58" width="720" height="520" rx="8" fill="#3b2a20" opacity=".08"/>'
            . $card . '</svg>';
    }

    private static function wavyRect(float $x, float $y, float $w, float $h, float $amp): string
    {
        $d = "M{$x} {$y}";
        $step = 40;
        for ($i = $x; $i < $x + $w; $i += $step) {
            $d .= ' q' . ($step / 2) . ' ' . (-$amp / 2) . ' ' . $step . ' 0';
        }
        for ($i = $y; $i < $y + $h; $i += $step) {
            $d .= ' q' . ($amp / 2) . ' ' . ($step / 2) . ' 0 ' . $step;
        }
        for ($i = $x + $w; $i > $x; $i -= $step) {
            $d .= ' q' . (-$step / 2) . ' ' . ($amp / 2) . ' ' . (-$step) . ' 0';
        }
        for ($i = $y + $h; $i > $y; $i -= $step) {
            $d .= ' q' . (-$amp / 2) . ' ' . (-$step / 2) . ' 0 ' . (-$step);
        }

        return $d . 'Z';
    }

    private static function motif(string $motif, string $a, string $ink): string
    {
        $heart = fn ($x, $y, $s) => '<path transform="translate(' . $x . ' ' . $y . ') scale(' . $s . ')" d="M0 12 C-30 -12 -14 -40 0 -22 C14 -40 30 -12 0 12Z" fill="' . $a . '"/>';
        $star = fn ($x, $y, $s) => '<path transform="translate(' . $x . ' ' . $y . ') scale(' . $s . ')" d="M0 -20 L5 -6 L20 -6 L8 3 L12 18 L0 9 L-12 18 L-8 3 L-20 -6 L-5 -6Z" fill="' . $a . '"/>';

        return match ($motif) {
            'hearts' => $heart(400, 190, 2.2) . $heart(300, 220, 1.1) . $heart(500, 215, 1.2) . $heart(640, 470, 1) . $heart(160, 460, .9),
            'balloons' => '<g fill="' . $a . '"><ellipse cx="340" cy="170" rx="34" ry="42"/><ellipse cx="410" cy="150" rx="38" ry="46" opacity=".75"/><ellipse cx="470" cy="180" rx="30" ry="38" opacity=".55"/></g>'
                . '<path d="M340 212 Q350 250 395 260 M410 196 Q400 240 398 260 M470 218 Q450 250 402 260" stroke="' . $ink . '" stroke-width="2" fill="none"/>',
            'flowers' => '<g fill="' . $a . '">' . implode('', array_map(fn ($p) => '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="16"/><circle cx="' . ($p[0] + 22) . '" cy="' . $p[1] . '" r="16"/><circle cx="' . ($p[0] + 11) . '" cy="' . ($p[1] - 19) . '" r="16"/><circle cx="' . ($p[0] + 11) . '" cy="' . ($p[1] + 19) . '" r="16"/>', [[330, 190], [440, 170], [160, 470], [610, 460]])) . '</g>',
            'moon' => '<path d="M430 140 A70 70 0 1 0 430 260 A55 55 0 1 1 430 140Z" fill="' . $a . '"/>' . $star(500, 170, 1) . $star(540, 230, .7) . $star(300, 200, .6),
            'leaves' => '<g fill="' . $a . '"><path d="M400 250 C360 210 360 160 400 130 C440 160 440 210 400 250Z"/><path d="M400 250 C340 240 310 200 320 170 C360 175 390 210 400 250Z" opacity=".7"/><path d="M400 250 C460 240 490 200 480 170 C440 175 410 210 400 250Z" opacity=".7"/></g>',
            'stars' => $star(400, 180, 2.4) . $star(300, 210, 1) . $star(500, 210, 1.1) . $star(170, 470, .8) . $star(630, 470, .9),
            'coffee' => '<path d="M350 170 L450 170 L440 250 Q438 262 425 262 L375 262 Q362 262 360 250Z" fill="' . $a . '"/><path d="M450 185 C485 185 485 230 445 230" stroke="' . $a . '" stroke-width="8" fill="none"/>'
                . '<path d="M380 150 C370 135 390 125 380 110 M410 150 C400 135 420 125 410 110" stroke="' . $a . '" stroke-width="4" fill="none" opacity=".6"/>',
            'sun' => '<circle cx="400" cy="190" r="50" fill="' . $a . '"/>',
            default => implode('', array_map(fn ($p) => '<rect x="' . $p[0] . '" y="' . $p[1] . '" width="12" height="24" rx="3" fill="' . $a . '" transform="rotate(' . $p[2] . ' ' . $p[0] . ' ' . $p[1] . ')" opacity="' . $p[3] . '"/>',
                [[330, 160, 20, 1], [380, 130, -30, .7], [430, 170, 45, 1], [480, 140, -10, .6], [300, 220, 60, .8], [510, 220, -50, .9], [400, 210, 10, .5]])),
        };
    }
}
