@extends('layouts.app')

{{-- UNLISTED redesign of the home page (/home-new, noindex). Same business facts as the home page (nothing invented: 16 years, 18,900 guests a year,
     Newstalk, reviews and posts are the source's); modern layout: big hero with the quiz in a card, stat strip, photo destination cards,
     how it works, popular packages, why Stagit, reviews, news, final call to action. The exact copy of stagit.ie stays on "/". --}}
@section('mega_menu', '1')
@section('content')
@php
    $img = require database_path('seeders/data/home-new-images.php');
    $stemPath = fn ($key) => \App\Models\Media::byStem('home-new-'.$key)?->path;
    $from = fn ($p) => collect($p->pricing ?? [])->min('price');
    $why = [
        ['We’ve done the research', 'With so many options out there it’s like finding a needle in a haystack. We’ve scoured the land and talked to the locals so you get the best of the Emerald Isle.', 'M21 21l-4.3-4.3M17 10.500a6.500 6.500 0 1 1-13 0 6.500 6.500 0 0 1 13 0z'],
        ['Experts in stag planning', 'We’ve been at it for 16 years and we’ve got all the craic and cunning to make your pal’s bash a belter.', 'M12 3l2.800 5.700 6.200.900-4.500 4.400 1.100 6.200L12 17.200 6.400 20.200l1.100-6.200L3 9.600l6.200-.900L12 3z'],
        ['Here to help at every turn', 'Guidance on picking the perfect spot, a hand with lodgings and shenanigans, and an online payment system the whole group can use.', 'M18 10a6 6 0 1 0-12 0v3a2 2 0 0 0 2 2h1v-5H6m12 0h-3v5h1a2 2 0 0 0 2-2v-3zm-3 7v1a3 3 0 0 1-3 3h-1'],
    ];
@endphp

{{-- Hero: same treatment as "Why Stagit": dark navy, subdued photo, gold and blue glows --}}
<section class="relative isolate overflow-hidden bg-brand-navy-dark text-white" aria-label="Find the best value stag party">
    @if($stemPath('hero'))
        <x-picture :path="$stemPath('hero')" alt="" sizes="100vw" :priority="true" class="absolute inset-0 -z-20 h-full w-full object-cover opacity-40 [filter:saturate(.85)]"/>
    @else
        <img src="{{ asset('images/stagit/men-beer-bg-min.webp') }}" alt="" width="2560" height="600" class="absolute inset-0 -z-20 h-full w-full object-cover opacity-40" fetchpriority="high">
    @endif
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(55%_60%_at_88%_8%,rgba(255,210,3,.2),transparent_60%),radial-gradient(50%_55%_at_0%_100%,rgba(32,162,238,.28),transparent_60%),linear-gradient(180deg,rgba(18,28,41,.86),rgba(18,28,41,.95))]" aria-hidden="true"></div>
    <div class="absolute inset-x-0 bottom-0 -z-10 h-24 bg-gradient-to-t from-brand-navy-dark to-transparent" aria-hidden="true"></div>
    <div class="relative mx-auto grid max-w-[1170px] items-center gap-10 px-4 py-12 lg:grid-cols-[1.1fr_1fr] lg:py-20">
        <div>
            <p class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-[.14em]"><span class="size-1.5 rounded-full bg-brand-gold"></span>Ireland’s leading stag company</p>
            <h1 class="mt-5 !text-[2.4rem] !font-extrabold !normal-case !leading-[1.1] !tracking-tight text-white sm:!text-[3.4rem]">Plan the stag party <span class="text-brand-gold">he’ll never forget.</span></h1>
            <p class="mt-5 max-w-xl text-lg leading-relaxed text-white/85">Compare 100s of packages to find the best value stag party in Ireland. Our package finder saves the average group €17 per person.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <button type="button" class="btn btn-primary !rounded-full !px-7 !py-3" @click="$store.modal.show()">Get a free quote</button>
                <a href="{{ route('packages.index') }}" class="inline-flex items-center rounded-full border border-white/40 px-7 py-3 text-sm font-bold uppercase tracking-wide text-white hover:bg-white hover:text-brand-navy">Browse packages</a>
            </div>
            <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-white/80">
                @foreach(['16 years of stag parties', 'Pay securely online', 'Hotels and activities sorted'] as $t)
                    <li class="flex items-center gap-2"><svg class="size-4 text-brand-teal" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M16.700 5.300a1 1 0 0 1 0 1.400l-7.500 7.500a1 1 0 0 1-1.400 0L3.300 9.700a1 1 0 1 1 1.400-1.400l3.800 3.800 6.800-6.800a1 1 0 0 1 1.400 0z"/></svg>{{ $t }}</li>
                @endforeach
            </ul>
        </div>
        <div class="rounded-2xl bg-white p-4 text-brand-navy shadow-2xl ring-1 ring-black/5 sm:p-6">
            <p class="mb-3 text-center text-lg font-bold">Find the best value <span class="text-brand-blue-dark">stag party</span> trip now</p>
            <x-hero-survey/>
        </div>
    </div>
</section>

{{-- Stats --}}
<section class="border-b border-slate-200 bg-white" aria-label="Stagit in numbers">
    <dl class="mx-auto grid max-w-[1170px] grid-cols-2 gap-y-6 px-4 py-8 text-center md:grid-cols-4">
        @foreach([['16', 'years planning stag parties'], ['18,900', 'people enjoy our parties each year'], [$destinationCount, 'destinations across Ireland and the UK'], ['Newstalk', 'where we have been featured']] as [$n, $l])
            <div class="px-2"><dt class="text-3xl font-extrabold tracking-tight text-brand-navy">{{ $n }}</dt><dd class="mt-1 text-sm text-ink-soft">{{ $l }}</dd></div>
        @endforeach
    </dl>
</section>

{{-- Destinations --}}
<section class="bg-brand-mist py-16" aria-labelledby="d-h">
    <div class="mx-auto max-w-[1170px] px-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.16em] text-brand-blue-dark">Where to?</p>
                <h2 id="d-h" class="mt-2 !text-[2rem] !font-extrabold !normal-case !tracking-tight">Best stag party destinations in Ireland</h2>
            </div>
            <a href="{{ route('destinations.index') }}" class="text-sm font-bold uppercase tracking-wide text-brand-blue-dark hover:underline">All destinations &rarr;</a>
        </div>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($dests as $d)
                <a href="{{ route('destinations.show', $d->slug) }}" class="group relative block aspect-[4/3] overflow-hidden rounded-2xl bg-brand-navy shadow-sm">
                    @php $dp = $stemPath($d->slug) ?: $d->image; @endphp
                    @if($dp)<x-picture :path="$dp" :alt="$img[$d->slug][1] ?? $d->name" sizes="(min-width: 1024px) 380px, (min-width: 640px) 45vw, 92vw" class="h-full w-full object-cover transition duration-500 group-hover:scale-105"/>@endif
                    <span class="absolute inset-0 bg-gradient-to-t from-brand-navy-dark/90 via-brand-navy/20 to-transparent"></span>
                    <span class="absolute inset-x-0 bottom-0 p-5 text-white">
                        <span class="block text-xl font-bold">Stag party {{ $d->name }}</span>
                        <span class="mt-1 flex items-center justify-between text-sm text-white/80"><span>{{ $d->packages_count }} {{ \Illuminate\Support\Str::plural('package', $d->packages_count) }}</span><span class="font-semibold text-brand-gold">Explore &rarr;</span></span>
                    </span>
                </a>
            @endforeach
        </div>
        <p class="mt-5 text-xs text-ink-soft">Photos: @foreach($img as $k => [$t, $a, $who, $lic]){{ $who }} ({{ $lic }}){{ $loop->last ? '' : ', ' }}@endforeach, via Wikimedia Commons. <a href="{{ route('credits') }}" class="underline">Photo credits</a></p>
    </div>
</section>

{{-- How it works --}}
<section class="bg-white py-16" aria-labelledby="h-h">
    <div class="mx-auto max-w-[1170px] px-4">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-xs font-bold uppercase tracking-[.16em] text-brand-blue-dark">Simple</p>
            <h2 id="h-h" class="mt-2 !text-[2rem] !font-extrabold !normal-case !tracking-tight">Everything you need for the ultimate stag party</h2>
        </div>
        <ol class="mt-10 grid gap-5 md:grid-cols-4">
            @foreach([['Some moolah to burn', 'Be ready to be a cash cow for this once-in-a-lifetime party. It’s worth every quid.'], ['A cozy place to crash', 'Not a dingy hostel with everyone crammed in like sardines. Accommodation fit for kings.'], ['Epic day to night activities', 'Paintballing, golf, bungee jumping or skydiving. Pick something everyone will enjoy (or at least survive).'], ['The best grub', 'Get fuelled for the night ahead with some serious nosh.']] as $i => [$t, $x])
                <li class="rounded-2xl border border-slate-200 p-6">
                    <span class="grid size-10 place-items-center rounded-full bg-brand-navy text-sm font-bold text-brand-gold">{{ $i + 1 }}</span>
                    <h3 class="mt-4 !text-[1.05rem] !font-bold !normal-case">{{ $t }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ink-soft">{{ $x }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- Popular packages --}}
@if($packages->isNotEmpty())
<section class="bg-brand-navy py-16 text-white" aria-labelledby="p-h">
    <div class="mx-auto max-w-[1170px] px-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.16em] text-brand-gold">Best sellers</p>
                <h2 id="p-h" class="mt-2 !text-[2rem] !font-extrabold !normal-case !tracking-tight !text-white">Our most popular stag party ideas</h2>
            </div>
            <a href="{{ url('/top-10-stag-parties') }}" class="text-sm font-bold uppercase tracking-wide text-brand-gold hover:underline">View all top stag parties &rarr;</a>
        </div>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($packages as $p)
                <article class="flex flex-col overflow-hidden rounded-2xl bg-white text-brand-navy shadow-lg">
                    <a href="{{ $p->url() }}" class="relative block aspect-[3/2] overflow-hidden bg-brand-mist" tabindex="-1" aria-hidden="true">
                        @if($p->coverPath())<x-picture :path="$p->coverPath()" :alt="$p->title" sizes="(min-width: 1024px) 380px, (min-width: 640px) 45vw, 92vw" class="h-full w-full object-cover"/>@endif
                        <span class="absolute left-3 top-3 rounded-full bg-brand-gold px-3 py-1 text-[11px] font-extrabold uppercase tracking-wide">Best seller</span>
                    </a>
                    <div class="flex flex-1 flex-col p-5">
                        <h3 class="!text-[1.05rem] !font-bold !normal-case"><a href="{{ $p->url() }}" class="text-brand-navy hover:text-brand-blue-dark">{{ $p->title }}</a></h3>
                        @if($from($p))<p class="mt-2 text-sm text-ink-soft">From <b class="text-xl text-brand-purple">&euro;{{ number_format($from($p)) }}</b> per person</p>@endif
                        <div class="mt-auto flex gap-2 pt-5">
                            <button type="button" class="btn btn-primary !rounded-full flex-1 !px-3 !py-2.5 !text-xs" data-title="Get an instant quote" data-subtitle="{{ $p->title }}" @click="$store.modal.show({form:'package_quote', packageId: {{ $p->id }}, ...$el.dataset})">Get quote</button>
                            <a href="{{ $p->url() }}" class="inline-flex flex-1 items-center justify-center rounded-full border border-brand-navy/25 px-3 py-2.5 text-xs font-bold uppercase tracking-wide hover:bg-brand-navy hover:text-white">Details</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Reviews: one big spotlight quote that rotates by itself, with the people listed beside it --}}
@if($testimonials->isNotEmpty())
@php $initials = fn ($n) => collect(preg_split('/\s+/', trim($n)))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode(''); @endphp
<section class="relative overflow-hidden bg-gradient-to-b from-brand-sky-light via-white to-brand-sky-light py-20 lg:py-28" aria-labelledby="r-h" data-reveal="up">
    <span class="pointer-events-none absolute -left-6 top-4 select-none font-serif text-[22rem] font-black leading-none text-brand-blue/10" aria-hidden="true">&ldquo;</span>
    <div class="relative mx-auto max-w-[1170px] px-4" x-data="{ i: 0, n: {{ $testimonials->count() }}, t: null, paused: false,
            go(k) { this.i = (k + this.n) % this.n; },
            start() { if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; this.t = setInterval(() => { if (!this.paused) this.go(this.i + 1); }, 8000); } }"
         x-init="start()" @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @focusout="paused = false">
        <div class="max-w-2xl">
            <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[.2em] text-brand-blue-dark"><span class="h-px w-8 bg-brand-blue-dark"></span>What customers say</p>
            <h2 id="r-h" class="mt-4 !text-[2.2rem] !font-extrabold !normal-case !leading-[1.1] !tracking-tight sm:!text-[2.8rem]">Happy stags. <span class="text-brand-blue-dark">Happier groups.</span></h2>
        </div>
        <div class="mt-10 grid gap-8 lg:grid-cols-[1fr_2fr] lg:items-stretch">
            <ul class="order-2 flex gap-3 overflow-x-auto pb-2 lg:order-1 lg:flex-col lg:overflow-visible lg:pb-0" role="tablist" aria-label="Customer reviews">
                @foreach($testimonials as $k => $t)
                    <li class="shrink-0 lg:shrink">
                        <button type="button" role="tab" :aria-selected="i === {{ $k }}" @click="go({{ $k }})"
                                class="flex w-full items-center gap-4 rounded-2xl border p-3 pr-6 text-left transition duration-300"
                                :class="i === {{ $k }} ? 'border-transparent bg-brand-navy text-white shadow-xl lg:translate-x-3' : 'border-slate-200 bg-white hover:border-brand-blue hover:shadow-md'">
                            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-blue to-brand-purple text-sm font-extrabold text-white ring-2 ring-offset-2 transition" :class="i === {{ $k }} ? 'ring-brand-gold ring-offset-brand-navy' : 'ring-transparent ring-offset-white'">{{ $initials($t->name) }}</span>
                            <span class="leading-tight"><b class="block text-[15px]">{{ $t->name }}</b>@if($t->location)<span class="text-xs" :class="i === {{ $k }} ? 'text-white/70' : 'text-ink-soft'">{{ $t->location }}</span>@endif</span>
                        </button>
                    </li>
                @endforeach
            </ul>
            <div class="relative order-1 overflow-hidden rounded-3xl bg-gradient-to-br from-brand-navy via-brand-navy-soft to-brand-purple-dark p-8 text-white shadow-2xl sm:p-12 lg:order-2">
                <span class="pointer-events-none absolute -right-8 -top-10 select-none font-serif text-[16rem] font-black leading-none text-brand-gold/15" aria-hidden="true">&rdquo;</span>
                <div class="relative grid min-h-[17rem]">
                    @foreach($testimonials as $k => $t)
                        <figure class="col-start-1 row-start-1 flex flex-col justify-between transition duration-700"
                                :class="i === {{ $k }} ? 'translate-y-0 opacity-100' : 'pointer-events-none translate-y-4 opacity-0'" :aria-hidden="i !== {{ $k }}">
                            <blockquote class="text-xl font-medium leading-relaxed sm:text-[1.65rem] sm:leading-[1.45]">&ldquo;{{ $t->quote }}&rdquo;</blockquote>
                            <figcaption class="mt-8 flex items-center gap-4">
                                <span class="grid size-14 place-items-center rounded-full bg-brand-gold text-lg font-extrabold text-brand-navy">{{ $initials($t->name) }}</span>
                                <span><b class="block text-lg">{{ $t->name }}</b>@if($t->location)<span class="text-sm text-white/70">{{ $t->location }}</span>@endif</span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
                <div class="relative mt-8 flex items-center justify-between">
                    <div class="flex gap-2">@foreach($testimonials as $k => $t)<button type="button" @click="go({{ $k }})" class="h-1.5 rounded-full transition-all duration-500" :class="i === {{ $k }} ? 'w-10 bg-brand-gold' : 'w-4 bg-white/30 hover:bg-white/60'" aria-label="Show review {{ $k + 1 }}"></button>@endforeach</div>
                    <div class="flex gap-2">
                        <button type="button" @click="go(i - 1)" class="grid size-11 place-items-center rounded-full border border-white/30 hover:bg-white hover:text-brand-navy" aria-label="Previous review"><svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M12.700 5.300a1 1 0 0 1 0 1.400L9.400 10l3.300 3.300a1 1 0 0 1-1.400 1.400l-4-4a1 1 0 0 1 0-1.400l4-4a1 1 0 0 1 1.400 0z"/></svg></button>
                        <button type="button" @click="go(i + 1)" class="grid size-11 place-items-center rounded-full bg-brand-gold text-brand-navy hover:bg-white" aria-label="Next review"><svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M7.300 14.700a1 1 0 0 1 0-1.400l3.300-3.300-3.300-3.300a1 1 0 0 1 1.400-1.400l4 4a1 1 0 0 1 0 1.400l-4 4a1 1 0 0 1-1.400 0z"/></svg></button>
                    </div>
                </div>
            </div>
        </div>
        <p class="mt-8 text-center"><a href="{{ route('testimonials') }}" class="text-sm font-bold uppercase tracking-wide text-brand-blue-dark hover:underline">Read all testimonials &rarr;</a></p>
    </div>
</section>
@endif

{{-- Why Stagit: dark photo band, big gold counters on the left, glass cards on the right --}}
<section class="relative isolate overflow-hidden bg-brand-navy-dark py-20 text-white lg:py-28" aria-labelledby="w-h" data-reveal="up">
    @if($stemPath('kilkenny'))<x-picture :path="$stemPath('kilkenny')" alt="" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover opacity-40"/>@endif
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(60%_60%_at_85%_10%,rgba(255,210,3,.18),transparent_60%),radial-gradient(50%_50%_at_0%_100%,rgba(32,162,238,.25),transparent_60%),linear-gradient(180deg,rgba(18,28,41,.88),rgba(18,28,41,.96))]" aria-hidden="true"></div>
    <div class="mx-auto grid max-w-[1170px] items-center gap-14 px-4 lg:grid-cols-[1.05fr_1fr]">
        <div>
            <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[.2em] text-brand-gold"><span class="h-px w-8 bg-brand-gold"></span>Why Stagit</p>
            <h2 id="w-h" class="mt-4 !text-[2.4rem] !font-extrabold !normal-case !leading-[1.08] !tracking-tight !text-white sm:!text-[3.2rem]">The first and only <span class="bg-gradient-to-r from-brand-gold to-[#ffb703] bg-clip-text text-transparent">dedicated stag company</span> in Ireland.</h2>
            <p class="mt-5 max-w-lg text-lg leading-relaxed text-white/75">Since our launch in 2008 we’ve sent over 10,000 happy customers to unforgettable stag parties in Ireland, the UK and Europe.</p>
            <dl class="mt-10 grid max-w-xl grid-cols-3 divide-x divide-white/15">
                <div class="pr-3"><dt class="sr-only">Years</dt><dd class="whitespace-nowrap text-3xl font-extrabold tracking-tight text-brand-gold sm:text-[2.6rem]"><span data-count-to="16">16</span></dd><p class="mt-1 text-xs uppercase tracking-wider text-white/60">years of stag parties</p></div>
                <div class="px-3"><dt class="sr-only">Customers</dt><dd class="whitespace-nowrap text-3xl font-extrabold tracking-tight text-brand-gold sm:text-[2.6rem]"><span data-count-to="10000">10,000</span>+</dd><p class="mt-1 text-xs uppercase tracking-wider text-white/60">happy customers</p></div>
                <div class="pl-3"><dt class="sr-only">Each year</dt><dd class="whitespace-nowrap text-3xl font-extrabold tracking-tight text-brand-gold sm:text-[2.6rem]"><span data-count-to="18900">18,900</span></dd><p class="mt-1 text-xs uppercase tracking-wider text-white/60">guests each year</p></div>
            </dl>
            <div class="mt-10"><button type="button" class="btn btn-primary !rounded-full !px-8 !py-3" @click="$store.modal.show()">Plan my stag party</button></div>
        </div>
        <div class="space-y-4" data-reveal-stagger>
            @foreach($why as $i => [$t, $x, $d])
                <div class="group relative overflow-hidden rounded-2xl border border-white/15 bg-white/[.07] p-6 pl-7 backdrop-blur-md transition duration-300 hover:-translate-y-1 hover:border-brand-gold/60 hover:bg-white/[.12] sm:p-7">
                    <span class="pointer-events-none absolute -right-2 -top-4 select-none text-[6rem] font-black leading-none text-white/[.06] transition group-hover:text-brand-gold/20" aria-hidden="true">0{{ $i + 1 }}</span>
                    <div class="relative flex items-start gap-5">
                        <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-brand-gold to-[#ff9f1c] text-brand-navy shadow-lg shadow-brand-gold/20 transition group-hover:rotate-6 group-hover:scale-110"><svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $d }}"/></svg></span>
                        <div>
                            <h3 class="!text-[1.2rem] !font-bold !normal-case !text-white">{{ $t }}</h3>
                            <p class="mt-1.5 text-[15px] leading-relaxed text-white/70">{{ $x }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- News --}}
@if($posts->isNotEmpty())
<section class="bg-white py-16" aria-labelledby="n-h">
    <div class="mx-auto max-w-[1170px] px-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.16em] text-brand-blue-dark">Blog</p>
                <h2 id="n-h" class="mt-2 !text-[2rem] !font-extrabold !normal-case !tracking-tight">Stag party ideas, tips &amp; news</h2>
            </div>
            <a href="{{ route('blog.index') }}" class="text-sm font-bold uppercase tracking-wide text-brand-blue-dark hover:underline">All news &rarr;</a>
        </div>
        <div class="mt-8 grid gap-5 md:grid-cols-3">
            @foreach($posts as $p)
                <article class="flex flex-col rounded-2xl border border-slate-200 p-6 transition hover:-translate-y-0.5 hover:shadow-lg">
                    @if($p->category)<p class="text-xs font-bold uppercase tracking-wide text-brand-blue-dark">{{ $p->category }}</p>@endif
                    <h3 class="mt-2 !text-[1.15rem] !font-bold !normal-case !leading-snug"><a href="{{ route('blog.show', $p->slug) }}" class="text-brand-navy hover:text-brand-blue-dark">{{ $p->title }}</a></h3>
                    <p class="mt-3 flex-1 text-sm leading-relaxed text-ink-soft">{{ \Illuminate\Support\Str::words(strip_tags($p->body ?: $p->excerpt), 28) }}</p>
                    <a href="{{ route('blog.show', $p->slug) }}" class="mt-4 text-sm font-bold uppercase tracking-wide text-brand-blue-dark hover:underline">Read more &rarr;</a>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Final call to action --}}
<section class="bg-brand-navy py-14 text-center text-white" aria-labelledby="c-h">
    <div class="mx-auto max-w-2xl px-4">
        <h2 id="c-h" class="!text-[2rem] !font-extrabold !normal-case !tracking-tight !text-white">Ready to start planning your stag party?</h2>
        <p class="mt-3 text-white/80">Tell us a little about the group and we’ll come back with the best value options.</p>
        <div class="mt-7 flex flex-wrap justify-center gap-3">
            <button type="button" class="btn btn-primary !rounded-full !px-8 !py-3" @click="$store.modal.show()">Get a free quote</button>
            <a href="{{ route('contact') }}" class="inline-flex items-center rounded-full border border-white/40 px-8 py-3 text-sm font-bold uppercase tracking-wide hover:bg-white hover:text-brand-navy">Contact us</a>
        </div>
    </div>
</section>
@endsection
