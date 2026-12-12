<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
@php $rtl = app()->getLocale() === 'ar'; $align = $rtl ? 'right' : 'left'; @endphp
<body style="margin:0;background:#f6f1ea;font-family:Georgia,'Times New Roman',serif;color:#1d1a17">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:36px 14px">
        <tr><td align="center">
            <table role="presentation" width="520" cellpadding="0" cellspacing="0" style="max-width:520px;width:100%;background:#ffffff;border:1px solid #e8dfd3">
                <tr><td align="center" style="padding:26px 30px 18px;border-bottom:1px solid #efe7dc;font-family:Arial,sans-serif;font-size:13px;letter-spacing:6px;font-weight:bold;color:#1d1a17">
                    SALLA · سلة
                </td></tr>
                @hasSection('photo')
                    <tr><td style="padding:0">@yield('photo')</td></tr>
                @endif
                <tr><td dir="{{ $rtl ? 'rtl' : 'ltr' }}" style="padding:30px 34px 10px;text-align:{{ $align }}">
                    <div style="font-family:Arial,sans-serif;font-size:11px;letter-spacing:3px;text-transform:uppercase;color:#b8532f;font-weight:bold">@yield('eyebrow')</div>
                    <h1 style="margin:10px 0 0;font-weight:normal;font-size:28px;line-height:1.25;color:#1d1a17">@yield('heading')</h1>
                </td></tr>
                <tr><td dir="{{ $rtl ? 'rtl' : 'ltr' }}" style="padding:12px 34px 30px;text-align:{{ $align }};font-family:Arial,sans-serif;font-size:15px;line-height:1.7;color:#3b352f">
                    @yield('body')
                </td></tr>
                <tr><td align="center" style="padding:18px 30px 24px;border-top:1px solid #efe7dc;font-family:Arial,sans-serif;font-size:12px;color:#8d857b">
                    {{ __('Wrapped with care in Amman') }} · <a href="{{ url('/') }}" style="color:#8d857b">{{ parse_url(config('app.url'), PHP_URL_HOST) }}</a>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
