@extends('layouts.inner')

@section('main')
    <h1 class="stg-title">Stag Party Activities</h1>
    <p class="stg-copy">Pick the activities for your stag party. Every activity can be added to a package with accommodation, food and nightclub entry.</p>
    <div class="mt-6">@include('partials.stg-tiles', ['items' => $styles, 'route' => 'travel-styles.show'])</div>
@endsection
