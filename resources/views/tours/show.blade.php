@extends('layouts.inner')

{{-- Location index (stagit.ie /stag-party-locations-ireland, -uk, -world-wide): intro text, then a photo tile per location. --}}
@php
    $places = \App\Models\Destination::where('is_active', true)->whereIn('id', $packages->pluck('destination_id')->unique())->orderBy('sort')->get();
    $faqs = $faqs ?? collect();
@endphp
@section('main')
    <h1 class="stg-title">{{ $type->name }}</h1>
    <div class="stg-copy">{!! $type->description ?: '<p>'.e($type->summary).'</p>' !!}</div>
    <div class="mt-6">@include('partials.stg-tiles', ['items' => $places, 'route' => 'destinations.show', 'suffix' => '', 'after' => ' Stag Party'])</div>
@endsection
@section('after')
    @if($others->isNotEmpty())
        <section class="mx-auto max-w-[1170px] px-4 pb-10">
            <h2 class="stg-title">More stag party locations</h2>
            <p class="text-center">@foreach($others as $o)<a class="btn btn-teal m-1" href="{{ route('tours.show', $o->slug) }}">{{ $o->name }}</a>@endforeach</p>
        </section>
    @endif
@endsection
