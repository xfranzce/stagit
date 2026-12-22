{{-- Content pages copied from stagit.ie (How to book, Why book with us, activity pages ...): hero with the quiz, H1 + text with sidebar. Edit in Admin > Pages. --}}
@extends('layouts.inner')

@section('main')
    <h1 class="stg-title">{{ $h1 ?? $page->title }}</h1>
    <div class="stg-copy">{!! $content !!}</div>
    <p class="mt-8 text-center"><button type="button" class="btn btn-primary" @click="$store.modal.show()">Get Free Quote</button></p>
@endsection

@section('after')
    @if($packages->isNotEmpty())
        <section class="mx-auto max-w-[1170px] px-4 pb-10">
            <div class="grid gap-6 md:grid-cols-3">@foreach($packages as $p)<x-stg-package :package="$p"/>@endforeach</div>
        </section>
    @endif
@endsection
