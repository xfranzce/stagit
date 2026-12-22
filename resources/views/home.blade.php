@extends('layouts.app')

{{-- Home page copied from stagit.ie (2026-12-22): hero + quiz, intro text with sidebar, "featured in" band, destinations, counter,
     "everything you need", featured packages, ideas, hotel partners, blog. Every line of text is the source's. --}}
@section('content')
@php
    $dests = [
        ['carrick-on-shannon', 'Stag Party Carrick on Shannon', "Carrick-on-Shannon is a grand spot that'll have you thinking you're in a fecking fairytale! The scenery is so stunning, and the lads are all so friendly. And we'll make you stock up on the Lucozade because it has lots of grand stag activities to enjoy!", 'front_page_1.webp'],
        ['kilkenny', 'Stag Party Kilkenny', 'Kilkenny is where the people are grand, the scenery is stunning, the pubs are hopping, and the hurling is fierce. Sure, it’s a teeny weeny town, but once you step on it, there’s no stepping back.', 'front_page_2.webp'],
        ['galway', 'Stag Party Galway', "Galway is located on the edge of the Atlantic Ocean, so it’s never too far away from a pint of Guinness and a stunning view of the sea. It's a city full of character and quirkiness, and once you visit, you'll never want to leave. Just make sure to bring a raincoat and an open mind!", 'front_page_3.webp'],
    ];
    $featured = \App\Models\Package::published()->with(['travelStyles'])->whereHas('destination', fn ($q) => $q->where('slug', 'carrick-on-shannon'))
        ->where(function ($q) { $q->where('title', 'like', 'Paintballing%')->orWhere('title', 'like', 'Dodgeball%')->orWhere('title', 'like', 'Bumper Football%'); })->get()
        ->sortBy(fn ($p) => array_search(strtok($p->title, ' '), ['Paintballing', 'Dodgeball', 'Bumper']) ?: 0)->take(3);
    if ($featured->isEmpty()) { $featured = $packages->take(3); }
    $reviewShort = ['"Everything was 100%, the stag was over the moon"', '"All I can say is what a weekend, thanks for everything"', '"All the lads were impressed with your online payment system."'];
@endphp
@include('partials.gst.survey-hero')

<div class="mx-auto max-w-[1170px] px-4 py-8">
    <div class="grid items-start gap-8 lg:grid-cols-[2fr_1fr]">
        <div class="stg-copy">
            <h1 class="stg-title !text-[1.45rem]">Epic Stag Party Celebration</h1>
            <p>Look who’s here! The man was picked as the best man. We know it’s such a happy feeling. The honor of being the best man is truly special, and we can feel the joy in the air. Yet, let’s shift gears from the wedding talk to the real excitement – the stag party in Ireland. Get ready for the grand celebration!</p>
            <p>Your fella’s stag party is coming up quickly, and that might scare you a little bit. There are so many stag party ideas out there, but really, where do you even start? If you haven’t a baldy notion, it’s easy to fall into a mediocre kind of stag party, which, c’mom, is not good for a last hooray, ya?</p>
            <p>Choosing the perfect spot for your stag party in Ireland can be a bit of a head-scratcher, but fear not! We’ve taken on the challenge of rounding up the very best Stag Party Ireland deals across the Emerald Isle, ensuring your celebration is as lively as a traditional Irish jig!</p>
            <p class="text-center"><button type="button" class="btn btn-primary" @click="$store.modal.show()">Get Free Quote</button></p>
            <img src="{{ asset('images/stagit/stag-party-ireland-400x250.jpg') }}" alt="Stag party Ireland" width="400" height="250" class="mx-auto my-4 h-auto w-[400px] max-w-full">

            <h2 class="stg-title !mt-10 !text-[1.6rem] !normal-case !tracking-[.05em]">We’re The Leading Ireland Stag Party Company</h2>
            <p>The experts in all things stag! With 16 years of expertise under our belts, we’ve masterfully curated countless wild and unforgettable <a href="{{ route('tours.show', 'ireland') }}">Stag parties across Ireland</a> and the <a href="{{ route('tours.show', 'uk') }}">UK</a>, so trust us when we say, we know a thing or two about throwing an epic bash.</p>
            <p>And we’re not just talking about any old party, no sir! We’re here to help you plan a Stag Party Ireland that’ll have your mate thanking his lucky stars he’s got a fella like you!</p>
            <h3 class="text-center !text-[1.05rem] !normal-case">Looking for the Best Stag Party Destination? We have <a href="{{ route('destinations.index') }}">something for you.</a></h3>
            <h3 class="!text-[1.05rem] !normal-case">So, how can we help you?</h3>
            <p><b>We’ve done the research for you:</b> With so many options out there, it’s like trying to find a needle in a haystack. But don’t worry. We’ve gone and done the impossible. We’ve scoured the land, talked to the locals, and even performed an Irish jig on the Blarney Stone to bring you the absolute best of the Emerald Isle.</p>
            <p><b>We’re experts in stag party planning:</b> We’ve been at it for donkey’s years, and we’ve got all the craic and cunning to make your pal’s bash a belter!</p>
            <p><b>We’re here to help:</b> Whether you need a bit of guidance on picking the perfect spot for your travels, or a hand with getting your lodgings and shenanigans all sorted out, we’re here to lend a hand at every turn!</p>
            <p class="text-center"><button type="button" class="btn btn-primary" @click="$store.modal.show()">Get Free Quote</button></p>
        </div>
        <aside class="mt-4 border border-brand-blue" aria-label="What customers say">
            <h4 class="px-3 pt-1 text-[1.3rem]">What Customers Say</h4>
            <ul class="space-y-4 px-5 py-6 text-sm">
                @foreach($reviewShort as $r)
                    <li class="flex gap-3 border-b border-brand-blue pb-4"><span class="mt-1 grid size-9 shrink-0 place-items-center rounded-full border-2 border-brand-blue text-brand-blue" aria-hidden="true"><x-icon name="user" class="size-5"/></span><span>{{ $r }}</span></li>
                @endforeach
            </ul>
            <p class="pb-4 text-center"><a class="uppercase text-brand-blue-dark hover:underline" href="{{ route('testimonials') }}">See all testimonials</a><small class="block text-brand-blue-dark">( 3 of {{ \App\Models\Testimonial::active()->count() ?: 103 }} )</small></p>
        </aside>
    </div>
</div>

<section class="stg-featured py-8" aria-label="Featured in">
    <div class="mx-auto flex max-w-[1170px] flex-wrap items-center gap-6 px-4">
        <h4 class="!text-white text-[2.2rem] font-extrabold uppercase !tracking-wide">We have been featured in</h4>
        <img src="{{ asset('images/stagit/news-talk-logo-side.jpg') }}" alt="Newstalk" width="180" height="56" class="h-14 w-auto" loading="lazy">
    </div>
</section>

<section class="mx-auto max-w-[1170px] px-4 py-10" aria-labelledby="dest-h">
    <h2 id="dest-h" class="stg-title">{{ $page->text('dest_title', 'Best Stag Party Destinations in Ireland') }}</h2>
    <p class="stg-copy">{{ $page->text('dest_intro', "Ireland is just chock-full of mighty towns that'll make your heart sing and your liver quiver! From morning 'til night, these beauties are perfect for stag weekends of all kinds. But here are some of the most requested destinations for life!") }}</p>
    <div class="mt-6 grid gap-6 md:grid-cols-3">
        @foreach($dests as [$slug, $name, $text, $img])
            <div class="text-center">
                <a href="{{ route('destinations.show', $slug) }}"><img src="{{ asset('images/stagit/'.$img) }}" alt="{{ $name }}" width="360" height="240" class="h-auto w-full" loading="lazy"></a>
                <h3 class="mt-4 !text-[1.05rem] !font-semibold !normal-case underline"><a class="text-brand-navy" href="{{ route('destinations.show', $slug) }}">{{ $name }}</a></h3>
                <p class="stg-copy text-left">{{ $text }}</p>
                <button type="button" class="btn btn-primary w-full" data-title="Get a free quote" data-subtitle="{{ $name }}" @click="$store.modal.show({form:'header_modal', ...$el.dataset})">Get Free Quote</button>
            </div>
        @endforeach
    </div>
</section>

<section class="stg-counter py-6" aria-label="Customers each year">
    <div class="mx-auto flex max-w-[1170px] flex-wrap items-center justify-center gap-4 px-4 text-center">
        <h3 class="!text-white text-[1.5rem] uppercase">Each Year Over</h3>
        <p class="whitespace-nowrap" aria-label="18,900"><span class="stg-digit">1</span><span class="stg-digit">8</span><span class="stg-digit !bg-transparent !border-0">,</span><span class="stg-digit">9</span><span class="stg-digit">0</span><span class="stg-digit">0</span></p>
        <h3 class="!text-white text-[1.5rem] uppercase">People Enjoy Our Parties</h3>
    </div>
</section>

<section class="mx-auto max-w-[1170px] px-4 py-10" aria-labelledby="need-h">
    <h2 id="need-h" class="text-center text-[1.6rem] font-semibold italic !normal-case !tracking-[.05em]">Here’s everything you need for the Ultimate Stag Party Ireland</h2>
    <div class="stg-copy">
        <p>If you have all of these, then expect an EPIC Stag Party Ireland!</p>
        <h3>1. Some moolah to burn</h3><p>Ah, we don’t mean burning all your cash, but at least be ready to be a cash cow for this once-in-a-lifetime party. But really, it’s worth every quid!</p>
        <h3>2. A cozy place to crash</h3><p>Now, we’re not talking about some dingy hostel where you're all crammed into one room like sardines. Naw, you need a cozy accommodation that's fit for kings.</p>
        <h3>3. Epic day to night activities lined up</h3><p>Here’s the time to get creative. You can go paintballing, golf, or if you're feeling brave, you could even try your hand at bungee jumping or skydiving. Just make sure it's something that everyone will enjoy (or at least survive).</p>
        <h3>4. The best grub</h3><p>We're big fans of good feed. And when you're at a stag party in Ireland, you need to make sure you're well-fueled for the night ahead. That means getting some serious nosh on the go.</p>
    </div>
    <h2 class="mt-8 text-center text-[1.6rem] font-semibold italic !normal-case !tracking-[.05em]">Experience the Best Stag Party Ireland with Stagit!</h2>
    <p class="stg-copy">Stagit.ie is the first and only dedicated stag company in Ireland. Since our launch in 2008, we've not only survived but thrived. In fact, we've sent over 10,000 happy customers to unforgettable Stag Party Ireland, the UK, and Europe.</p>
    <h3 class="mt-6 text-center !text-[1.1rem] !normal-case">Ready to start planning your next Stag Party Ireland? <a class="text-brand-blue" href="{{ route('contact') }}">Contact us</a> now to get started!</h3>
</section>

<section class="mx-auto max-w-[1170px] px-4 pb-10" aria-labelledby="feat-h">
    <h4 id="feat-h" class="sr-only">Featured Stag Party Ideas</h4>
    <div class="grid gap-6 md:grid-cols-3">@foreach($featured as $p)<x-stg-package :package="$p" :compact="true"/>@endforeach</div>
    <p class="mt-8 text-center"><a href="{{ url('/top-10-stag-parties') }}" class="inline-block rounded-[7px] border border-[#35abf0] px-3 py-1 text-sm uppercase text-black hover:bg-[#35abf0] hover:text-white">View All Of Our Top Stag Parties</a></p>
</section>

<section class="mx-auto max-w-[1170px] px-4 py-6" aria-labelledby="ideas-h">
    <h2 id="ideas-h" class="stg-title">{{ $page->text('ideas_title', 'Best Stag Party Ideas in Ireland') }}</h2>
    <div class="stg-copy">
        <p>Ireland the feckin' perfect spot for a proper stag party! You won't find a better mix of breathtaking scenery, gas craic-filled pubs, and the friendliest locals this side of the Atlantic. And don't be worrying about finding the best ideas for the lads' big bash, we've got you covered - from daring outdoor escapades to the finest whiskey tastings.</p>
        <p>Hey, <b>adrenaline junkies!</b> We dare you to try surfing or cliff jumping adventure in County Clare. Best experience ever!</p>
        <p>Now, for our <b>foodie lads</b>, you gotta take a food tour in Galway or learn how to cook traditional Irish cuisine.</p>
        <p>Of course, it isn’t a Stag Party Ireland without the touch of history. For the <b>history buffs</b> out there, explore ancient castles and ruins in the Boyne Valley or visit historical sites in Belfast.</p>
        <p>And this one’s important! This is for all of you - the real Irish <b>party animals</b>. Experience the buzzing nightlife of Dublin or Galway, including pub crawls and <a href="{{ url('/blogs/live-music-galway-this-weekend') }}">live music</a> performances.</p>
    </div>
    <p class="text-center"><button type="button" class="btn btn-primary" @click="$store.modal.show()">Get Free Quote</button></p>
</section>

<section class="bg-brand-mist py-10" aria-labelledby="hotels-h">
    <div class="mx-auto max-w-[1170px] px-4 text-center">
        <h3 id="hotels-h" class="stg-title !text-[1.3rem]">Our Hotel Partners</h3>
        <img src="{{ asset('images/stagit/partners-min.jpg') }}" alt="Our hotel partners: Radisson Blu, Jurys Inn and Maldron Hotels" width="1100" height="170" class="mx-auto h-auto max-w-full" loading="lazy">
    </div>
</section>

<section class="mx-auto max-w-[1170px] px-4 py-10" aria-labelledby="news-h">
    <h2 id="news-h" class="stg-title">Stag party ideas, tips &amp; news</h2>
    {{-- As on stagit.ie: the three newest posts as text cards (title, first 50 words, blue Read More, category, share icons), then page numbers. --}}
    @php
        $latest = \App\Models\Post::published()->whereIn('slug', [
            'discover-the-charm-of-courtyard-apartments-in-carrick-on-shannon',
            'stag-party-activities-in-galway',
            'strike-up-the-fun-exploring-galway-bowling-scene',
        ])->orderBy('id')->get();
        if ($latest->isEmpty()) { $latest = $posts->take(3); }
        $pages = max(1, (int) ceil(\App\Models\Post::published()->count() / 12));
    @endphp
    <div class="grid gap-x-10 gap-y-8 md:grid-cols-3">
        @foreach($latest as $p)
            @php $url = route('blog.show', $p->slug); @endphp
            <article class="text-left">
                <h3 class="!text-[1.9rem] !font-normal !normal-case !leading-[1.15] tracking-wide text-[#222]"><a href="{{ $url }}" class="!text-[#222]">{{ $p->title }}</a></h3>
                <p class="mt-4 text-left text-[14px] leading-[1.8] tracking-wide text-[#999]">{{ \Illuminate\Support\Str::words(strip_tags($p->body ?: $p->excerpt), 50, '') }}</p>
                <p class="my-4 text-center"><a href="{{ $url }}" class="inline-block rounded-md bg-[#2e93ea] px-4 py-1.5 text-[14px] tracking-wide text-[#cecece] hover:bg-[#25364c]">Read More</a></p>
                @if($p->category)<p class="text-left text-[14px] tracking-wide text-[#2e93ea]"><svg class="mr-2 inline-block h-4 w-4 text-[#999]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 2h12a1 1 0 0 1 1 1v19l-7-5-7 5V3a1 1 0 0 1 1-1z"/></svg>{{ $p->category }}</p>@endif
                <div class="mt-3 flex gap-1" aria-label="Share">
                    @foreach([['Facebook','https://www.facebook.com/sharer/sharer.php?u=','M14 8V6.5c0-.7.2-1.2 1.3-1.2H17V2.2C16.6 2.1 15.6 2 14.5 2 12 2 10.3 3.5 10.3 6.2V8H7.5v3.4h2.8V22H14V11.4h2.6L17 8h-3z'],['X','https://twitter.com/share?url=','M4 4l7 9.5L4.3 20h1.8l5.7-5.5 4 5.5H20l-7.3-10L19.4 4h-1.8l-5.2 5-3.7-5H4z'],['LinkedIn','https://www.linkedin.com/shareArticle?url=','M5 9h3v10H5V9zm1.5-4.5a1.7 1.7 0 1 1 0 3.4 1.7 1.7 0 0 1 0-3.4zM10 9h2.9v1.4c.5-.9 1.6-1.6 3.1-1.6 3 0 3.6 2 3.6 4.6V19h-3v-5c0-1.2 0-2.7-1.7-2.7S13 12.600 13 14v5h-3V9z'],['Pinterest','https://pinterest.com/pin/create/button/?url=','M12 3a9 9 0 0 0-3.3 17.400c-.1-.7-.1-1.800 0-2.600l1-4.300s-.3-.5-.3-1.300c0-1.200.7-2.100 1.600-2.100.7 0 1.100.6 1.100 1.200 0 .7-.5 1.900-.7 2.900-.2.900.4 1.600 1.300 1.600 1.600 0 2.800-1.700 2.800-4.100 0-2.200-1.600-3.700-3.800-3.700-2.600 0-4.100 1.900-4.100 3.900 0 .8.3 1.600.7 2.100l-.1.600c-.1.300-.2.400-.5.300-1.500-.7-2.200-2.700-2.200-4.200 0-3.200 2.300-6.200 6.800-6.200 3.600 0 6.300 2.600 6.300 5.900 0 3.500-2.200 6.300-5.200 6.300-1 0-2-.5-2.300-1.200l-.6 2.400c-.2.900-.8 2-1.300 2.700A9 9 0 1 0 12 3z']] as [$n,$base,$d])
                        <a href="{{ $base . urlencode($url) }}" rel="nofollow noopener" target="_blank" aria-label="Share on {{ $n }}" class="flex h-[38px] w-[38px] items-center justify-center border border-[#ccc] text-[#2e93ea] hover:bg-[#2e93ea] hover:text-white"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $d }}"/></svg></a>
                    @endforeach
                </div>
            </article>
        @endforeach
    </div>
    <nav class="mt-10 flex flex-wrap items-center justify-center gap-1 text-[14px]" aria-label="Pagination">
        <span class="bg-[#2e93ea] px-3 py-1.5 text-[#cecece]">1</span>
        @if($pages > 1)<a class="bg-[#cecece] px-3 py-1.5 text-[#2e93ea] hover:bg-[#2e93ea] hover:text-[#cecece]" href="{{ route('blog.index', ['page' => 2]) }}">2</a>@endif
        @if($pages > 3)<span class="px-3 py-1.5 text-[#2e93ea]">&hellip;</span>@endif
        @if($pages > 2)<a class="bg-[#cecece] px-3 py-1.5 text-[#2e93ea] hover:bg-[#2e93ea] hover:text-[#cecece]" href="{{ route('blog.index', ['page' => $pages]) }}">{{ $pages }}</a>@endif
        @if($pages > 1)<a class="bg-[#cecece] px-3 py-1.5 text-[#2e93ea] hover:bg-[#2e93ea] hover:text-[#cecece]" href="{{ route('blog.index', ['page' => 2]) }}">Next &rarr;</a>@endif
    </nav>
</section>
@endsection
