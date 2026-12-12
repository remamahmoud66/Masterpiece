<?php

/*
| Free photos from Unsplash (https://unsplash.com/license) — two per item.
| Products: photo 1 is a studio shot whose backdrop was shifted to the house cream (#F3EFE9) after download,
| photo 2 is the lifestyle shot shown on hover. Originals before the studio pass: resources/images-src/products-before-studio.
| Files are downloaded once into public/images/photos/{folder}/{slug}-{n}.jpg
| (see the photo download script in README). The seeders use them when present,
| otherwise they fall back to the generated drawings.
*/

return [
    'products' => [
        'butter-croissant-duo' => ['1709798288301-719572ca8e98', '1530610476181-d83430b64dcd'],
        'zaatar-olive-oil-croissant' => ['1691480162735-9b91238080f6', '1763207291707-e2cf471ed72b'],
        'wild-thyme-honey-250g' => ['1720765491527-2f57eaefdcbb', '1613548058193-1cd24c1bebcf'],
        'homemade-strawberry-jam-300g' => ['1653476597420-8e1fe1cf66f7', '1569614078353-2bf54d3acc0d'],
        'labneh-balls-in-olive-oil' => ['1633893215271-f7e1fca081ad', '1605092338945-dd32028c031d'],
        'nutty-granola-350g' => ['1600841812010-48df4b759b24', '1641536885341-301aeb52f1c0'],
        'arabic-coffee-with-cardamom-250g' => ['1604924434662-4127d9fa3070', '1774529233247-d3f34ed11994'],
        'turkish-coffee-medium-roast-250g' => ['1590865199959-0b0ee081c530', '1661685249316-a06e692e1cb2'],
        'ethiopian-single-origin-beans-250g' => ['1587049016823-69ef9d68bd44', '1524350876685-274059332603'],
        'cold-brew-bottle-330ml' => ['1605206319326-527391db8e36', '1654818117776-9ae6519173d7'],
        'ceramic-espresso-cup' => ['1789683951663-8f495e6ffbca', '1572286258217-40142c1c6a70'],
        'new-york-cheesecake-slice' => ['1676300185983-d5f242babe34', '1567171466295-4afa63d45416'],
        'mini-chocolate-fudge-cake' => ['1607206608117-31f7a8a0ee46', '1768260732302-12822bd6427b'],
        'chocolate-chip-cookies-6' => ['1747494750619-e599070ee148', '1634188023615-7e08901193b6'],
        'pistachio-maamoul-8' => ['1661416957190-7e3c0793e5b9', '1786174045066-72297be6e9f4'],
        'dark-chocolate-bar-70' => ['1587132164684-cfd0b8214d8e', '1592290321458-49b80f943a26'],
        'salted-caramel-truffles-9' => ['1583480241328-87b2795fbb8f', '1549007994-cb92caebd54b'],
        'fresh-orange-juice-500ml' => ['1577680716097-9a565ddc2007', '1650547001322-145ff2c0bed7'],
        'pomegranate-juice-500ml' => ['1626792078870-b5c999a7d155', '1603028769333-009800f4e059'],
        'lemon-mint-500ml' => ['1620400183452-c6e4c7933bd3', '1575596510825-f748919a2bf7'],
        'fresh-milk-1l' => ['1549127024-18ee7271c819', '1634141510639-d691d86f47be'],
        'sparkling-red-grape-750ml' => ['1612279621492-4f2d14579d19', '1559817166-312cb04bcafd'],
        'citrus-mix-1kg' => ['1709828933413-96855c9cfcc2', '1577234286642-fc512a5f8f11'],
        'red-apples-6' => ['1669295456118-e5982337c8d4', '1619546813926-a78fa6372cd2'],
        'medjool-dates-500g' => ['1649335889120-4084d7456c7c', '1771231591559-d19c89ad118a'],
        'red-rose-bouquet-7' => ['1707999051327-4555c896a8d7', '1494972308805-463bc619d34e'],
        'white-tulip-bunch' => ['1613341689162-376a6c2f7b64', '1777397659659-fab87c3210da'],
        'babys-breath-mini-bouquet' => ['1608153917100-3bd2426fde7c', '1608153917926-c467b4e23b6f'],
        'soft-knitted-scarf' => ['1609803384069-19f3e5a70e75', '1610659878461-6cbcf6d68ae4'],
        'scented-soy-candle' => ['1608070418607-f29f37137376', '1759262151253-375c311347c7'],
    ],
    'baskets' => [
        'petite-round-wicker' => ['1591178516117-3808c032f9e7', '1646170629004-b3c84a27fc17'],
        'oval-picnic-basket' => ['1610247672792-2cdf792445f1', '1590166774851-bc49b23a18fe'],
        'grand-lidded-hamper' => ['1769286145156-70a40fff80ec', '1455669175216-9017c9b02fc6'],
        'pine-crate' => ['1615485737555-3643755b9b98', '1568447280412-b3f8f2bdbbb6'],
        'olive-wood-tray' => ['1783508905253-0862333b8dd8', '1524084848619-1161d3c8501a'],
        'walnut-slide-box' => ['1544793849-d282437dc3e8', '1770816307472-945144576a1f'],
        'kraft-gift-box' => ['1702066054572-08bfd519f1d2', '1575833948662-cc99178abbb8'],
        'blush-magnetic-box' => ['1513780194864-9ac1138f93ac', '1549465220-1a8b9238cd48'],
        'noir-window-box' => ['1671749999622-4087a86868cc', '1674620213535-9b2a2553ef40'],
    ],
    'ready-made' => [
        'the-morning-table' => ['1654966479598-6e84522fa5bf', '1737700088910-8c22735cf11f'],
        'sunday-brunch' => ['1584450149783-8073785c47f9', '1737700089482-e6ce492f712f'],
        'coffee-lovers' => ['1634250530142-9f100192b8c8', '1573068012813-e4c7558d8765'],
        'get-well-soon' => ['1576221506205-a1b45deb55a9', '1790107064096-a1beb5e5fa47'],
        'sweet-on-you' => ['1644890587854-2ba0a218616d', '1644745547446-f04a49a3693f'],
        'blessed-gathering' => ['1633677658580-2535af0cfb00', '1770617476915-7269d29d27dc'],
        // Light replacements for the darker first photos (Dec 2026).
        'espresso-hour' => ['1606462531602-29f689431baf'],
        'cold-brew-mornings' => ['1731681963953-b959cb773c1a'],
        'roses-and-bubbles' => ['1712583183504-591e836d8bea'],
        'village-breakfast' => ['1676037150590-e771ac7e35ec'],
    ],
    // Large editorial pictures for the home page.
    'hero' => [
        'hero-1' => ['1714492367075-2045314712af'],
    ],
];
