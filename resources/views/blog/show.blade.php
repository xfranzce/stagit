@extends('layouts.inner')

@section('main')
    <article>
        <h1 class="stg-title !text-[1.5rem]">{{ $post->title }}</h1>
        <p class="mb-4 text-center text-xs text-ink-soft">{{ $post->published_at->format('F j, Y') }}@if($post->category) &middot; {{ $post->category }}@endif</p>
        <div class="stg-copy">{!! $post->body !!}</div>
    </article>
@endsection
@section('after')@include('partials.gst.contact-today')@endsection
