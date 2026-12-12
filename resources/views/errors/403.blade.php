@extends('errors.layout')
@php($ar = app()->getLocale() === 'ar')
@section('code', '403')
@section('heading'){!! $ar ? 'هذا الباب <em>مغلق</em>' : 'This door is <em>closed</em>' !!}@endsection
@section('text'){{ $ar ? 'ليس لديك صلاحية لفتح هذه الصفحة.' : 'You do not have permission to open this page.' }}@endsection
