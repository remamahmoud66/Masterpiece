<!doctype html>
@php $rtl = app()->getLocale() === 'ar'; $align = $rtl ? 'right' : 'left'; @endphp
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<body style="margin:0;background:#faf6f1;font-family:Arial,sans-serif;color:#231a15">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:40px 16px">
        <tr><td align="center">
            <table width="480" cellpadding="0" cellspacing="0" dir="{{ $rtl ? 'rtl' : 'ltr' }}" style="text-align:{{ $align }};background:#ffffff;border-radius:16px;padding:36px;border:1px solid #e9e0d6">
                <tr><td style="font-size:22px;font-weight:bold">Salla · سلة</td></tr>
                <tr><td style="padding-top:20px;font-size:15px;line-height:1.6">
                    {{ __('Hello :name,', ['name' => $name]) }}<br>
                    {{ __('Use this code to reset your password. It expires in 15 minutes.') }}
                </td></tr>
                <tr><td align="center" style="padding:28px 0">
                    <span dir="ltr" style="display:inline-block;font-size:34px;letter-spacing:10px;font-weight:bold;background:#f6e7df;color:#a24c2f;padding:14px 24px;border-radius:12px">{{ $code }}</span>
                </td></tr>
                <tr><td style="font-size:13px;color:#8a7b70">{{ __('If you did not ask for this, you can ignore this email.') }}</td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
