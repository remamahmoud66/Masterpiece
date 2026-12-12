@extends('emails.layout')

@php $next = $occasion->nextDate(); @endphp

@section('eyebrow', __('A little reminder'))
@section('heading', __(":name's :type is on :date", ['name' => $occasion->person_name, 'type' => mb_strtolower(__('occasion_type.' . $occasion->type)), 'date' => $next->translatedFormat('l j F')]))

@section('body')
    <p style="margin:0 0 14px">{{ __('Hello :name,', ['name' => $occasion->user->name]) }}</p>
    <p style="margin:0 0 20px">{{ __('You asked us to remind you. Order by the day before and we deliver it fresh, anywhere in Jordan, with your handwritten QR card.') }}</p>

    @if ($ideas->isNotEmpty())
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
            <tr>
                @foreach ($ideas as $idea)
                    <td width="33%" valign="top" style="padding:0 4px">
                        <a href="{{ route('shop.readyMadeShow', $idea) }}" style="text-decoration:none;color:#1d1a17">
                            <img src="{{ $idea->coverUrl('sm') }}" alt="" width="150" style="display:block;width:100%;height:auto;background:#f2efea">
                            <div style="font-family:Georgia,serif;font-size:15px;margin-top:8px">{{ $idea->localized('name') }}</div>
                            <div style="font-size:12px;color:#8d857b">{{ jod($idea->price) }} {{ __('JOD') }}</div>
                        </a>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    <p style="margin:24px 0 0">
        <a href="{{ route('shop.baskets') }}" style="display:inline-block;background:#1d1a17;color:#ffffff;text-decoration:none;padding:13px 22px;font-size:13px;letter-spacing:1px">{{ __('Build a gift') }}</a>
    </p>
@endsection
