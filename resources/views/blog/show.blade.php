@extends('layouts.inner')

@section('main')
    <article>
        <h1 class="stg-title !text-[1.5rem]">{{ $post->title }}</h1>
        <p class="mb-4 text-center text-xs text-ink-soft" data-audit-skip>@if($post->category !== 'Directory'){{ $post->published_at->format('F j, Y') }} &middot; @endif{{ $post->category }}</p>
        <div class="stg-copy">{!! $post->body !!}</div>
    </article>
@endsection
@section('after')@include('partials.gst.contact-today')@endsection
