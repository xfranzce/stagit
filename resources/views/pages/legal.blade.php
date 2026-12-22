@extends('layouts.inner', ['contactToday' => false])

@section('main')
    <h1 class="stg-title">{{ $page->title }}</h1>
    <div class="stg-copy">{!! $content !!}</div>
    <p class="mt-8 text-sm text-ink-soft">Version {{ \App\Models\Setting::get('terms_version', config('stagit.terms_version')) }}</p>
@endsection
