{{-- Right-hand column of stagit.ie inner pages: hen activity box, In The Press, Testimonials, Why Choose Us. Text copied from the source. --}}
@php $side = \App\Models\Testimonial::active()->limit(3)->get(); @endphp
<aside class="space-y-5" aria-label="More about Stagit">
    @yield('sidebar_top')
    <div>
        <p class="text-[1.4rem] font-bold leading-[2] text-brand-navy">Are you looking for a Hen Activity only Event? Click below for more</p>
        <p class="mt-2 text-center"><a href="https://xhilarateevents.com/" rel="nofollow noopener" target="_blank"><img src="{{ asset('images/stagit/xhilarate-events.jpg') }}" alt="Xhilarate Events, Ireland's biggest provider of stag, hen and corporate event activities" width="335" height="190" class="mx-auto h-auto max-w-full" loading="lazy"></a></p>
    </div>
    <div class="stg-side">
        <h4 class="t">In The Press</h4>
        <div class="inner"><p>See who's talking about our Ireland stag party services.</p></div>
        <img src="{{ asset('images/stagit/news-talk-logo-side.jpg') }}" alt="Newstalk" width="358" height="111" class="w-full" loading="lazy">
    </div>
    @if($side->isNotEmpty())
        <div class="stg-side">
            <h4 class="t">Testimonials</h4>
            <ul class="inner space-y-5">
                @foreach($side as $r)
                    <li class="border-b border-brand-blue pb-4 last:border-0"><span class="block">“{{ \Illuminate\Support\Str::limit(trim($r->quote, '“”" '), 140) }}”</span><b class="mt-1 block">{{ $r->name }}</b></li>
                @endforeach
            </ul>
            <p class="pb-3 text-center"><a class="uppercase text-brand-blue-dark hover:underline" href="{{ route('testimonials') }}">See all testimonials</a><small class="block text-brand-blue-dark">( {{ $side->count() }} of {{ \App\Models\Testimonial::active()->count() }} )</small></p>
        </div>
    @endif
    @include('partials.gst.reasons')
</aside>
