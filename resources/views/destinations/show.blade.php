@extends('layouts.inner')

{{-- One location (stagit.ie /articles/stag-party-galway/): H1, intro text, then the package grid (two columns) next to the sidebar. --}}
@section('main')
    <h1 class="stg-title">{{ $destination->tagline && ! str_starts_with($destination->tagline, 'Stag party in') ? $destination->tagline : $destination->name.' Stag Party' }}</h1>
    <div class="stg-copy">
        @if($destination->description){!! $destination->description !!}@elseif($destination->summary)<p>{{ $destination->summary }}</p>@endif
    </div>
    @if($packages->isEmpty())
        <p class="stg-copy mt-6">We are adding packages for {{ $destination->name }}. <a href="{{ route('contact') }}">Ask us for a quote</a> and we will put one together for your group.</p>
    @else
        <ul class="mt-6 grid gap-8 sm:grid-cols-2">@foreach($packages as $p)<li><x-stg-package :package="$p"/></li>@endforeach</ul>
    @endif
@endsection
@section('after')
    @if($others->isNotEmpty())
        <section class="mx-auto max-w-[1170px] px-4 pb-10" aria-labelledby="more-dest">
            <h2 id="more-dest" class="stg-title">More stag party destinations</h2>
            <p class="text-center leading-10">@foreach($others->take(24) as $o)<a class="m-1 inline-block bg-brand-blue px-3 text-sm uppercase tracking-wide text-white hover:bg-brand-navy" href="{{ route('destinations.show', $o->slug) }}">{{ $o->name }}</a>@endforeach</p>
        </section>
    @endif
    @include('partials.gst.contact-today')
@endsection
