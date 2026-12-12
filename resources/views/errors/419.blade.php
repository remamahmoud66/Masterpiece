@extends('errors.layout')
@php($ar = app()->getLocale() === 'ar')
@section('code', '419')
@section('heading'){!! $ar ? 'انتهت <em>الجلسة</em>' : 'Your session <em>ended</em>' !!}@endsection
@section('text'){{ $ar ? 'مرّ وقت طويل على هذه الصفحة. ارجع وحاول مرة أخرى، هديتك محفوظة.' : 'This page was open for a while. Go back and try again; your gift is safe.' }}@endsection
@section('second')<a class="btn" href="javascript:history.back()">{{ $ar ? 'رجوع' : 'Go back' }}</a>@endsection
