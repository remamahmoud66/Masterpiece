@extends('errors.layout')
@php($ar = app()->getLocale() === 'ar')
@section('code', '503')
@section('heading'){!! $ar ? 'نعيد <em>ترتيب الدار</em>' : 'We are <em>rearranging the house</em>' !!}@endsection
@section('text'){{ $ar ? 'صيانة قصيرة. نعود خلال دقائق.' : 'A short pause for maintenance. We will be back in minutes.' }}@endsection
