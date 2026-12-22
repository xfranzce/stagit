@extends('layouts.inner')

@section('main')
    <h1 class="stg-title">Stag Party Locations</h1>
    <p class="stg-copy">Choose your stag party location below and pick a package, or customise one that fits your budget and the groom's personality.</p>
    <div class="mt-6">@include('partials.stg-tiles', ['items' => $destinations, 'route' => 'destinations.show', 'after' => ' Stag Party'])</div>
@endsection
