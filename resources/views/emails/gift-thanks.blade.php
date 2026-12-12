@extends('emails.layout')

@section('eyebrow', __('A reply to your gift'))
@section('heading', __(':name opened your gift and replied', ['name' => $card->reply_name ?: $card->order->recipient_name]))

@section('body')
    <p style="margin:0 0 18px">{{ __('Hello :name,', ['name' => $card->order->user->name]) }}</p>
    <div style="border-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}:3px solid #b8532f;background:#faf5ef;padding:18px 20px;font-family:Georgia,serif;font-size:19px;line-height:1.5;color:#1d1a17">
        “{{ $card->reply_message }}”
        <div style="margin-top:10px;font-family:Arial,sans-serif;font-size:13px;color:#8d857b">— {{ $card->reply_name ?: $card->order->recipient_name }}</div>
    </div>
    <p style="margin:22px 0 0">
        <a href="{{ route('account.order', $card->order) }}" style="display:inline-block;background:#1d1a17;color:#ffffff;text-decoration:none;padding:13px 22px;font-size:13px;letter-spacing:1px">{{ __('See your order') }}</a>
    </p>
@endsection
