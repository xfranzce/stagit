@extends('layouts.inner')

{{-- One package: the stagit.ie card in full width, plus the activity text. --}}
@section('main')
    <h1 class="stg-title">{{ $package->title }}</h1>
    <div class="mx-auto max-w-md"><x-stg-package :package="$package"/></div>
    @if($package->description)<div class="stg-copy mt-6">{!! $package->description !!}</div>@endif
    <p class="stg-copy mt-6 text-center">
        @if($package->destination)<a class="btn btn-teal" href="{{ route('destinations.show', $package->destination->slug) }}">All {{ $package->destination->name }} packages</a>@endif
    </p>
    @if($related->isNotEmpty())
        <h2 class="stg-title mt-10 !text-[1.3rem]">More packages</h2>
        <ul class="grid gap-8 sm:grid-cols-2">@foreach($related->take(2) as $p)<li><x-stg-package :package="$p"/></li>@endforeach</ul>
    @endif
@endsection
