{{-- Testimonial cards in the stagit.ie style: white card, red quote corner, round photo, name, date, stars.
     Vars: $testimonials (collection), $limit (default 3), $title (optional heading), $titleTag (h2 default; h1 on /testimonials), $tint (default true: #f1faff next to white sections; false = always white) --}}
@php $list = $testimonials->take($limit ?? 3); @endphp
@if($list->isNotEmpty())
{{-- data-tint-near-white: app.js (initTintNearWhite) turns the background #f1faff when the section above or below is white --}}
<section class="bg-white py-14" @if($tint ?? true) data-tint-near-white @endif aria-label="What our travelers say">
    <div class="container-x">
        @if(! empty($title))@php $tt = $titleTag ?? 'h2'; @endphp<{{ $tt }} class="mb-10 text-center text-2xl font-extrabold sm:text-3xl">{!! $title !!}</{{ $tt }}>@endif
        <div data-carousel="md" class="-mx-4 flex snap-x snap-mandatory gap-6 overflow-x-auto px-4 pb-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden md:mx-0 md:grid md:grid-cols-3 md:overflow-visible md:px-0">
            @foreach($list as $r)
                @include('partials.gst.testimonial-card', ['class' => 'w-[85%] snap-center md:w-auto'])
            @endforeach
        </div>
    </div>
</section>
@endif
