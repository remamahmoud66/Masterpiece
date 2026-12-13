<?php

/*
| One-time helper: downloads the Unsplash photos listed in database/seeders/photos.php
| into public/images/photos as light WebP files, in three sizes:
|   {slug}-1.webp     big   (product page, zoom)       900 x 1125
|   {slug}-1-sm.webp  small (grids, cards, thumbnails) 600 x 750
|   {slug}-1-xs.webp  phone (grids on a 1x-2x phone)   360 x 450, picked by the browser (srcset in Gallery.jsx)
| Unsplash's image service does the resizing, so PHP needs no image extension.
| Run:  php database/download-photos.php
*/

$list = require __DIR__ . '/seeders/photos.php';
$base = __DIR__ . '/../public/images/photos';

$sizes = [
    'products' => ['' => 'w=900&h=1125&fit=crop&crop=entropy&q=70', '-sm' => 'w=600&h=750&fit=crop&crop=entropy&q=62', '-xs' => 'w=360&h=450&fit=crop&crop=entropy&q=62'],
    'hero' => ['' => 'w=1300&q=58', '-sm' => 'w=800&q=58'],
];

foreach ($list as $folder => $items) {
    @mkdir("$base/$folder", 0777, true);
    $variants = $sizes[$folder] ?? $sizes['products'];

    foreach ($items as $slug => $ids) {
        foreach ($ids as $i => $id) {
            foreach ($variants as $suffix => $params) {
                $file = "$base/$folder/$slug-" . ($i + 1) . "$suffix.webp";
                if (file_exists($file) && filesize($file) > 3000) {
                    continue;
                }

                $data = @file_get_contents("https://images.unsplash.com/photo-$id?$params&fm=webp");
                if ($data === false || strlen($data) < 3000) {
                    echo "FAILED  $folder/$slug-" . ($i + 1) . "$suffix\n";

                    continue;
                }

                file_put_contents($file, $data);
                echo 'ok      ' . str_pad("$folder/$slug-" . ($i + 1) . $suffix, 56) . round(strlen($data) / 1024) . " KB\n";
            }
        }
    }
}
