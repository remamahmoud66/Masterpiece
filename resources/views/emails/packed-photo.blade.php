@extends('emails.layout')

@section('photo')
    @if (is_file($photoPath))
        <img src="{{ $message->embed($photoPath) }}" alt="{{ __('Your wrapped gift') }}" width="520" style="display:block;width:100%;max-width:520px;height:auto">
    @endif
@endsection

@section('eyebrow', __('Order :ref', ['ref' => $order->reference]))
@section('heading', __('Here it is, wrapped by hand'))

@section('body')
    <p style="margin:0 0 14px">{{ __('Hello :name,', ['name' => $order->user->name]) }}</p>
    <p style="margin:0 0 18px">{{ __('This is your gift for :recipient, just before it leaves our studio. We hope it makes their day.', ['recipient' => $order->recipient_name]) }}</p>
    <p style="margin:0">
        <a href="{{ route('account.order', $order) }}" style="display:inline-block;background:#1d1a17;color:#ffffff;text-decoration:none;padding:13px 22px;font-size:13px;letter-spacing:1px">{{ __('Follow your order') }}</a>
    </p>
@endsection
