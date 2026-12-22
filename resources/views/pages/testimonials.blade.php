{{-- Testimonials, as on stagit.ie/testimonials: a list of customer quotes. Cards: Admin > Testimonials. --}}
@extends('layouts.inner')

@section('main')
    <h1 class="stg-title">Testimonials</h1>
    @if($testimonials->isNotEmpty())
        <ul class="space-y-6">
            @foreach($testimonials as $r)
                <li class="flex gap-4 border-b border-brand-blue pb-5">
                    <span class="mt-1 grid size-12 shrink-0 place-items-center rounded-full border-2 border-brand-blue text-brand-blue" aria-hidden="true"><x-icon name="user" class="size-6"/></span>
                    <figure><blockquote class="stg-copy !mb-1">“{{ trim($r->quote, '“”" ') }}”</blockquote><figcaption class="text-sm font-bold">{{ $r->name }}</figcaption></figure>
                </li>
            @endforeach
        </ul>
    @else
        <p class="stg-copy">Customer testimonials will appear here.</p>
    @endif
@endsection
