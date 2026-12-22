@extends('layouts.inner')

{{-- One activity (stagit.ie activity detail pages): H1 + copied text, then the packages that include it. --}}
@section('main')
    <h1 class="stg-title">{{ $style->name }}</h1>
    <div class="stg-copy">@if($style->description){!! $style->description !!}@else<p>{{ $style->summary }}</p>@endif</div>
    @if($packages->isNotEmpty())
        <h2 class="stg-title mt-8 !text-[1.3rem]">{{ $style->name }} stag party packages</h2>
        <ul class="mt-4 grid gap-8 sm:grid-cols-2">@foreach($packages->take(24) as $p)<li><x-stg-package :package="$p"/></li>@endforeach</ul>
    @endif
@endsection
@section('after')@include('partials.gst.contact-today')@endsection
