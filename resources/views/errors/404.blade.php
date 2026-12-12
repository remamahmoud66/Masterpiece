@extends('errors.layout')
@php($ar = app()->getLocale() === 'ar')
@section('code', '404')
@section('heading'){!! $ar ? 'هذه الصفحة <em>ليست هنا</em>' : 'This page is <em>not here</em>' !!}@endsection
@section('text'){{ $ar ? 'ربما تغيّر الرابط أو انتهت صلاحيته. سلالنا ما زالت بانتظارك.' : 'The link may have changed or expired. Our baskets are still waiting for you.' }}@endsection
@section('second')<a class="btn" href="{{ url('/baskets') }}">{{ $ar ? 'تصفّح السلال' : 'Browse baskets' }}</a>@endsection
