@extends('emails.layout')

@section('eyebrow', __('Order :ref', ['ref' => $order->reference]))
@section('heading', __(':name chose when to receive your gift', ['name' => $order->recipient_name]))

@section('body')
    <p style="margin:0 0 16px">{{ __('Hello :name,', ['name' => $order->user->name]) }}</p>
    <p style="margin:0 0 18px">{{ __('Good news: your gift has an address now. We will prepare it fresh and deliver it on the day they picked.') }}</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;background:#faf5ef;border:1px solid #efe5d8">
        <tr><td style="padding:14px 18px;font-size:13px;color:#8d857b;width:110px">{{ __('Delivery') }}</td><td style="padding:14px 18px;font-size:15px;color:#1d1a17"><b>{{ $order->delivery_date?->translatedFormat('l j F Y') }}</b></td></tr>
        <tr><td style="padding:0 18px 14px;font-size:13px;color:#8d857b">{{ __('City') }}</td><td style="padding:0 18px 14px;font-size:15px;color:#1d1a17">{{ __($order->city) }} · {{ $order->area }}</td></tr>
    </table>
    <p style="margin:22px 0 0">
        <a href="{{ route('account.order', $order) }}" style="display:inline-block;background:#1d1a17;color:#ffffff;text-decoration:none;padding:13px 22px;font-size:13px;letter-spacing:1px">{{ __('See your order') }}</a>
    </p>
@endsection
