<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#f7f7f5">
{{-- the same bow as files (search results, phones, bookmarks): the old icon was inside the page, which search engines cannot use --}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32 48x48">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
{{-- the headline and text fonts start downloading at once, so the first paint already uses them and titles do not
     re-wrap (and move the page) when they arrive late (QA: layout shift) --}}
@foreach (app()->getLocale() === 'ar'
    ? ['3a7b8d1a2f45-Iura6YBj_oCad4k1nzSBC45I.woff2', '6bda0a5ca05d-Iurf6YBj_oCad4k1l8KiHrRpiYlJ.woff2']
    : ['2fed1d1b2e19-co3bmX5slCNuHLi8bLeY9MK7whWMhyjYqXtK.woff2', '25e309824439-co3ZmX5slCNuHLi8bLeY9MK7whWMhyjYrEtImSo.woff2', '66cfc06567d6-xn7gYHE41ni1AdIRggexSg.woff2'] as $font)
    <link rel="preload" href="{{ asset('vendor/fonts/' . $font) }}" as="font" type="font/woff2" crossorigin>
@endforeach
<link href="{{ asset('vendor/fonts/fonts.css') }}" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
<script nonce="{{ Vite::cspNonce() }}">
    // Shared settings + translated words for the JavaScript files.
    window.SALLA = {
        locale: @json(app()->getLocale()),
        auth: @json(auth()->check()),
        loginUrl: @json(route('login')),
        publicUrl: @json(config('salla.public_url')),   // base for QR codes (reachable from a phone)
        currency: @json(__('JOD')),
        i18n: {},   // Arabic: filled by the script below (English needs none: the key IS the English text)
    };
</script>
@if (app()->getLocale() === 'ar')
    {{-- a separate file the browser keeps (it changes only when lang/ar.json changes) --}}
    <script src="{{ \App\Http\Controllers\TranslationsController::url() }}" nonce="{{ Vite::cspNonce() }}"></script>
@endif
