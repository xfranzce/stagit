@extends('layouts.inner', ['contactToday' => false])

@section('main')
    <h1 class="stg-title">Photo credits</h1>
    <div class="stg-copy">
        <p>The photographs, logos and text on this website were copied from stagit.ie, the original Stagit website, with the owner's permission. Each photo's source address is stored with it in the media library (Admin &gt; Media).</p>
        <p>[CONFIRM: add credits for any photographer or agency whose images stagit.ie licensed, and replace any image whose licence does not cover this domain.]</p>
        @if($credits)
            <ul>@foreach($credits as $c)<li>{{ $c['title'] ?? '' }}@if(! empty($c['artist'])) &middot; {{ $c['artist'] }}@endif @if(! empty($c['license'])) &middot; {{ $c['license'] }}@endif</li>@endforeach</ul>
        @endif
    </div>
@endsection
