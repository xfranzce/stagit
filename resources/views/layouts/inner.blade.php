@extends('layouts.app')

{{-- Inner page layout copied from stagit.ie: hero with the quiz, then H1 + content column (8/12) with the sidebar (4/12),
     then optional extra sections and "Ready to start planning". Sections: main, after. Data: sidebar (bool), contactToday (bool). --}}
@section('content')
    @include('partials.gst.survey-hero')
    @if(View::hasSection('main') || ($sidebar ?? true))
    <div class="mx-auto max-w-[1170px] px-4 py-8 {{ ($sidebar ?? true) ? 'grid items-start gap-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]' : '' }}">
        <div class="min-w-0">@yield('main')</div>
        @if($sidebar ?? true)@include('partials.gst.sidebar')@endif
    </div>
    @endif
    @yield('after')
    @if($contactToday ?? false)@include('partials.gst.contact-today')@endif
@endsection
