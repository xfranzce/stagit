{{-- Testimonials, as on stagit.ie/testimonials: intro, then every customer comment. Cards: Admin > Testimonials. --}}
@extends('layouts.inner')

@section('main')
    <h1 class="stg-title">Testimonial</h1>
    <div class="stg-copy">
        <h3 class="!text-[#ff6600]"><strong>Stagit reviews &amp; customer comments</strong></h3>
        <p>Below is feedback we’ve being getting from our customers lately. We have over 103 glowing reviews from satisfied customers. We strive to make every stag party one you wont forget so we make sure to account for everything so all you need to worry about is having the crack with your friends. Feel free to review us if you have been on one of our previous weekend away.</p>
    </div>
    @if($testimonials->isNotEmpty())
        <ul class="space-y-6">
            @foreach($testimonials as $r)
                <li class="border-b border-brand-blue pb-5">
                    @if($r->location)<h3 class="!text-[1.1rem]">{{ $r->location }}</h3>@endif
                    <blockquote class="stg-copy !mb-1">{!! nl2br(e(trim($r->quote, '“”" '))) !!}</blockquote>
                    <p class="text-sm font-bold">{{ $r->name }}</p>
                </li>
            @endforeach
        </ul>
    @else
        <p class="stg-copy">Customer testimonials will appear here.</p>
    @endif
    <div class="stg-copy mt-6">
        <p>Now, you’ve heard it from the lads themselves!</p>
        <p><strong class="text-[#ff6600]">If you’ve booked a stag party with us on, we would love it if you could leave us comments about your weekend party using the form below.</strong></p>
        <p class="text-center"><button type="button" class="btn btn-primary" @click="$store.modal.show()">Leave a comment</button></p>
    </div>
@endsection
