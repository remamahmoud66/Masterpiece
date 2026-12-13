{{-- The React shell: every page that has moved to React starts from this one HTML page.
     React (resources/react/main.jsx) draws the page inside #root; the veil below plays while it loads. --}}
@php
    $css = fn (string $file) => asset("css/{$file}.css") . '?v=' . filemtime(public_path("css/{$file}.css"));
    $user = auth()->user();
    // the admin dashboard is its own small app: salla.css + admin.css, no shop styles and no veil (as layouts/admin did)
    $admin = request()->is('admin', 'admin/*');
    // title, description, language addresses and structured data of this page (App\Support\Seo)
    $seo = $seo ?? \App\Support\Seo::forRequest(request());
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head')
    @if ($photo = \App\Support\FirstData::firstPhoto($preload ?? []))
        {{-- the list's first photo is the largest thing on the screen: start it with the page, not after React --}}
        <link rel="preload" as="image" href="{{ $photo }}" fetchpriority="high">
    @endif
    {{-- data-seo: these describe the FIRST page only; Layout.jsx removes them when React moves to another page --}}
    <title data-seo>{{ $seo['title'] }}</title>
    <meta data-seo name="description" content="{{ $seo['description'] }}">
    @if ($seo['index'])
        <link data-seo rel="canonical" href="{{ $seo['canonical'] }}">
        @foreach ($seo['alternates'] as $lang => $href)
            <link data-seo rel="alternate" hreflang="{{ $lang }}" href="{{ $href }}">
        @endforeach
    @else
        <meta data-seo name="robots" content="noindex, nofollow">
    @endif
    {{-- the preview card when a link is shared (WhatsApp, Facebook, X…) --}}
    <meta data-seo property="og:type" content="{{ $seo['type'] }}">
    <meta data-seo property="og:site_name" content="{{ __('Salla') }}">
    <meta data-seo property="og:title" content="{{ $seo['title'] }}">
    <meta data-seo property="og:description" content="{{ $seo['description'] }}">
    <meta data-seo property="og:image" content="{{ $seo['image'] }}">
    @if ($seo['index'])
        <meta data-seo property="og:url" content="{{ $seo['canonical'] }}">
    @endif
    <meta data-seo property="og:locale" content="{{ app()->getLocale() === 'ar' ? 'ar_JO' : 'en_US' }}">
    <meta data-seo property="og:locale:alternate" content="{{ app()->getLocale() === 'ar' ? 'en_US' : 'ar_JO' }}">
    @isset($seo['price'])
        <meta data-seo property="product:price:amount" content="{{ $seo['price'] }}">
        <meta data-seo property="product:price:currency" content="JOD">
    @endisset
    <meta data-seo name="twitter:card" content="summary_large_image">
    @foreach ($seo['json_ld'] as $block)
        <script data-seo type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode($block, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endforeach
    <script nonce="{{ Vite::cspNonce() }}">
        // who is signed in, and the addresses React needs (the rest of window.SALLA is in partials/head)
        window.SALLA.user = @json($user ? ['name' => $user->name, 'email' => $user->email, 'is_admin' => $user->isAdmin()] : null);
        window.SALLA.contact = @json(config('salla.contact'));
        window.SALLA.preload = @json($preload ?? new stdClass());   // a list page's first data, so it draws complete at once
        // each stylesheet's version, so a page always gets the latest one after a change
        window.SALLA.css = @json(collect(glob(public_path('css/*.css')))->mapWithKeys(fn ($f) => [basename($f, '.css') => filemtime($f)]));
    </script>
    {{-- dark mode is a choice (the light porcelain is the house default): applied before anything is drawn, so no flash --}}
    @unless ($admin)
        <script nonce="{{ Vite::cspNonce() }}">try { if (localStorage.getItem('salla.theme') === 'dark') document.documentElement.dataset.theme = 'dark'; } catch (e) {}</script>
    @endunless
    <link rel="stylesheet" href="{{ $css('salla') }}">
    {{-- The first page's own stylesheet is already in the HTML, so the page is drawn styled from the start
         and does not jump when its file arrives (QA: layout shift). usePageStyle() finds it by its id and reuses it. --}}
    @php
        $pageStyles = match (true) {
            request()->is('login', 'register', 'forgot-password*') => ['auth'],
            request()->is('/') => ['home'],
            request()->is('cards') => ['cards'],
            request()->is('checkout') => ['checkout'],
            request()->is('ready-made') => ['ready-made'],
            request()->is('ready-made/*') => ['product', 'ready-made'],
            request()->is('products/*') => ['product'],
            request()->is('my-basket*', 'profile', 'favorites', 'occasions') => ['account'],
            request()->is('orders/*/thank-you') => ['success'],
            request()->is('card/*') => ['unbox'],
            request()->is('gift/*') => ['gift'],
            default => [],
        };
    @endphp
    @foreach ($admin ? [] : $pageStyles as $page)
        <link rel="stylesheet" id="page-css-{{ $page }}" data-users="0" data-first="1" href="{{ $css($page) }}">
    @endforeach
    {{-- each page adds its own stylesheet here (resources/react/lib/usePageStyle.js), before the house styles --}}
    <meta name="page-styles" id="page-styles">
    @if ($admin)
        <link rel="stylesheet" href="{{ $css('admin') }}">
    @else
        <link rel="stylesheet" href="{{ $css('maison') }}">
        <link rel="stylesheet" href="{{ $css('assistant') }}">
        <link rel="stylesheet" href="{{ $css('dark') }}">
    @endif
    @viteReactRefresh
    @vite('resources/react/main.jsx')
</head>
<body class="{{ $admin ? 'admin' : '' }}" data-shell="{{ $admin ? 'admin' : 'shop' }}">
    @unless ($admin)
    <div class="maison-veil" id="maison-veil" aria-hidden="true"><div class="mark">
        <svg class="veil-bow" viewBox="-86 -10 172 132" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">
            <path class="loops" pathLength="1" d="M0 40 C -30 -12, -98 -8, -80 31 C -67 59, -26 51, 0 40 C 26 51, 67 59, 80 31 C 98 -8, 30 -12, 0 40 Z"/>
            <path class="tails" pathLength="1" d="M-2 44 C -10 72, -27 97, -46 118 M2 44 C 10 72, 27 97, 46 118"/>
            <circle class="knot" cx="0" cy="40" r="9" fill="currentColor" stroke="none"/>
        </svg>
        <span class="name">{{ app()->getLocale() === 'ar' ? 'سلة' : 'SALLA' }}</span>
    </div></div>
    <script nonce="{{ Vite::cspNonce() }}">try { if (sessionStorage.getItem('salla.veil')) document.getElementById('maison-veil').classList.add('veil-pass'); else sessionStorage.setItem('salla.veil', '1'); } catch (e) {}</script>
    @endunless
    <div id="root"></div>
    @foreach (['success', 'status', 'error'] as $type)
        @if (session($type))
            <script nonce="{{ Vite::cspNonce() }}">window.SALLA.flash = { message: @json(session($type)), type: @json($type === 'error' ? 'error' : 'success') };</script>
        @endif
    @endforeach
</body>
</html>
