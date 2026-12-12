@extends('errors.layout')
@php($ar = app()->getLocale() === 'ar')
@section('code', '500')
@section('heading'){!! $ar ? 'حدث خطأ <em>من جهتنا</em>' : 'Something went wrong <em>on our side</em>' !!}@endsection
@section('text'){{ $ar ? 'نحن نعمل على إصلاحه. جرّب مرة أخرى بعد لحظات.' : 'We are on it. Please try again in a moment.' }}@endsection
