@extends('emails.layout')

@section('eyebrow', __('Order :ref', ['ref' => $order->reference]))
@section('heading', __('We have your order'))

@section('body')
    <p style="margin:0 0 16px">{{ __('Hello :name,', ['name' => $order->user->name]) }}</p>
    <p style="margin:0 0 18px">{{ __('Thank you. We will prepare your gift fresh and keep you posted at every step.') }}</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;background:#faf5ef;border:1px solid #efe5d8">
        <tr><td style="padding:14px 18px;font-size:13px;color:#8d857b;width:110px">{{ __('For') }}</td><td style="padding:14px 18px;font-size:15px;color:#1d1a17"><b>{{ $order->recipient_name }}</b></td></tr>
        <tr><td style="padding:0 18px 14px;font-size:13px;color:#8d857b">{{ __('Delivery') }}</td><td style="padding:0 18px 14px;font-size:15px;color:#1d1a17">
            @if ($order->awaitingRecipient())
                {{ __('They will choose the address and the day from the link you send them.') }}
            @else
                {{ $order->delivery_date?->translatedFormat('l j F Y') }} · {{ __($order->city) }}
            @endif
        </td></tr>
        <tr><td style="padding:0 18px 14px;font-size:13px;color:#8d857b">{{ __('Total') }}</td><td style="padding:0 18px 14px;font-size:15px;color:#1d1a17">{{ number_format((float) $order->total, 3) }} {{ __('JOD') }} · {{ $order->payment_method === 'card' ? __('Paid by card') : __('Cash on delivery') }}</td></tr>
    </table>
    <p style="margin:22px 0 0">
        <a href="{{ route('account.order', $order) }}" style="display:inline-block;background:#1d1a17;color:#ffffff;text-decoration:none;padding:13px 22px;font-size:13px;letter-spacing:1px">{{ __('See your order') }}</a>
    </p>
@endsection
