{{-- Salla's own error pages: self-contained (no database, no auth), so they still render when the app is unwell. --}}
@php($ar = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ $ar ? 'ar' : 'en' }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · {{ $ar ? 'سلة' : 'Salla' }}</title>
    <meta name="theme-color" content="#ffffff">
    <link href="{{ asset('vendor/fonts/fonts.css') }}" rel="stylesheet">
    <style>
        :root { --ink: #1c1b1a; --muted: #6f6c68; --accent: #9b4433; --line: #e9e2d8; --cream: #edece9;
            --serif: 'Cormorant Garamond', 'Noto Naskh Arabic', Georgia, serif; --sans: 'Manrope', 'Tajawal', system-ui, sans-serif; }
        html[lang="ar"] { --serif: 'Noto Naskh Arabic', 'Cormorant Garamond', serif; --sans: 'Tajawal', 'Manrope', sans-serif; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100svh; display: grid; grid-template-rows: auto 1fr auto; background: #fff; color: var(--ink); font-family: var(--sans); -webkit-font-smoothing: antialiased; }
        header, footer { padding: 26px 32px; display: flex; justify-content: center; }
        header a { font-family: var(--serif); font-size: 22px; letter-spacing: .38em; color: var(--ink); text-decoration: none; text-transform: uppercase; padding-inline-start: .38em; }
        html[lang="ar"] header a { letter-spacing: 0; font-size: 30px; font-weight: 700; }
        main { display: grid; place-items: center; padding: 20px; text-align: center; }
        .code { font-family: var(--serif); font-size: clamp(110px, 22vw, 240px); line-height: .85; color: transparent; -webkit-text-stroke: 1px var(--accent); letter-spacing: .02em; }
        .rule { width: 56px; height: 1px; background: var(--accent); margin: 34px auto 26px; }
        h1 { font-family: var(--serif); font-weight: 400; font-size: clamp(28px, 4vw, 42px); margin: 0 0 12px; }
        html[lang="ar"] h1 { font-weight: 700; }
        h1 em { color: var(--accent); }
        html[lang="ar"] em { font-style: normal; }   /* Arabic has no true italic */
        p { color: var(--muted); max-width: 440px; margin: 0 auto 32px; line-height: 1.7; font-size: 15px; }
        .actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
        .btn { display: inline-flex; align-items: center; height: 48px; padding: 0 28px; border: 1px solid var(--ink); font-size: 11px; letter-spacing: .18em; text-transform: uppercase; text-decoration: none; color: var(--ink); transition: background .3s, color .3s, border-color .3s; }
        html[lang="ar"] .btn { letter-spacing: 0; font-size: 14px; }
        .btn.solid, .btn:hover { background: var(--ink); color: #fff; }
        .btn.solid:hover { background: var(--accent); border-color: var(--accent); }
        footer { font-size: 12px; color: var(--muted); letter-spacing: .14em; text-transform: uppercase; }
        html[lang="ar"] footer { letter-spacing: 0; }
    </style>
</head>
<body>
    <header><a href="{{ url('/') }}">{{ $ar ? 'سلة' : 'Salla' }}</a></header>
    <main>
        <div>
            <div class="code" aria-hidden="true">@yield('code')</div>
            <div class="rule"></div>
            <h1>@yield('heading')</h1>
            <p>@yield('text')</p>
            <div class="actions">
                <a class="btn solid" href="{{ url('/') }}">{{ $ar ? 'العودة للرئيسية' : 'Back to the house' }}</a>
                @hasSection('second')
                    @yield('second')
                @endif
            </div>
        </div>
    </main>
    <footer>{{ $ar ? 'سلة · دار الهدايا · عمّان' : 'Salla · Maison de cadeaux · Amman' }}</footer>
</body>
</html>
