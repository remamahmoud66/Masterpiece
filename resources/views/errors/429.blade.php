@extends('errors.layout')
@php($ar = app()->getLocale() === 'ar')
@section('code', '429')
@section('heading'){!! $ar ? 'على <em>مهلك</em> شوي' : 'A little <em>slower</em>, please' !!}@endsection
@section('text'){{ $ar ? 'وصلنا طلبات كثير بوقت قصير. استنّى دقيقة وجرّب مرة ثانية.' : 'Too many tries in a short time. Wait a minute, then try again.' }}@endsection
