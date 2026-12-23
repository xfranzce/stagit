{{-- Header copied from stagit.ie (2026-12-22): navy bar, logo left, blue uppercase menu (Home, Packages, About Us, Directory,
     Login & Pay, Contact Us) with drop-downs, yellow "Enquire now". Sticky: stays at the top while scrolling. --}}
@php
    $mega = trim($__env->yieldContent('mega_menu')) === '1';   // photo mega menu: only on pages that ask for it (/home-new)
    $tops = [
        'ireland' => ['Top 5 Ireland', ['carrick-on-shannon', 'carlingford', 'kilkenny', 'galway', 'mullingar']],
        'world-wide' => ['Top 5 World Wide', ['benidorm', 'barcelona', 'prague', 'riga', 'budapest']],
        'uk' => ['Top 5 UK', ['birmingham', 'bristol', 'edinburgh', 'liverpool', 'newcastle']],
    ];
    $destModels = \App\Models\Destination::where('is_active', true)->get()->keyBy('slug');
    $dest = $destModels->pluck('name', 'slug');
    $styles = $mega ? \App\Models\TravelStyle::active()->get()->take(8) : collect();
    $types = \App\Models\TourType::active()->get()->keyBy('slug');
    $packages = [];
    foreach ($tops as $slug => [$label, $places]) {
        $items = [];
        foreach ($places as $d) {
            if (isset($dest[$d])) { $items[] = [$dest[$d], route('destinations.show', $d), $destModels[$d]->image ?? null]; }
        }
        $packages[] = [$label, isset($types[$slug]) ? route('tours.show', $slug) : '#', $items, 'View all'];
    }
    $about = [
        ['Stag Party Ideas', url('/stag-party-ideas-guide'), 'Inspiration for your stag weekend', 'sparkle', null],
        ['How to Book', url('/how-to-book'), 'From enquiry to booking, step by step', 'calendar', null],
        ['Why Book With Us', url('/why-book-with-us'), 'What you get when you book with Stagit', 'shield', null],
        ['Blog', route('blog.index'), 'Latest news, tips and guides', 'book', null],
    ];
    $contact = [
        ['Enquiry Form', route('contact'), 'Ask us a question or request a quote', 'chat'],
        ['Booking Form', 'https://my-stagit.ie/booking-form?type=stag', 'Ready to book? Start here', 'calendar'],
        ['Advertise', url('/advertise'), 'Promote your business with Stagit', 'tag'],
    ];
    $dirs = \App\Models\Page::where('slug', 'like', '%-directory')->orderBy('slug')->get(['slug', 'title']);
    // Directory thumbnails (mega menu only): the destination photo, else the cover of a package in that place, else a stag photo.
    $dirThumbs = [];
    if ($mega) {
        $pkgs = \Illuminate\Support\Facades\Cache::remember('menu.dir-package-photos', 3600, fn () => \App\Models\Package::published()->with('images')->get()->map(fn ($p) => [mb_strtolower($p->title), $p->coverPath()])->filter(fn ($r) => $r[1])->values()->all());
        foreach ($dirs as $d) {
            $ds = preg_replace('/-directory$/', '', $d->slug);
            $label = str_replace([' On ', 'Uk'], [' on ', 'UK'], ucwords(str_replace('-', ' ', $ds)));
            $path = $destModels[$ds]->image ?? null;
            if (! $path && ! in_array($ds, ['stag', 'uk', 'world-wide'], true)) {
                $needle = mb_strtolower(str_replace('-', ' ', $ds));
                foreach ($pkgs as [$t, $img]) { if (str_contains($t, $needle)) { $path = $img; break; } }
            }
            $dirThumbs[$d->slug] = [$label, $path];
        }
        // places with no photo of their own each get a different unused package photo, so no thumbnail repeats
        $used = collect($dirThumbs)->pluck(1)->filter()->all();
        $pool = collect($pkgs)->pluck(1)->unique()->reject(fn ($i) => in_array($i, $used, true))->values();
        $n = 0;
        foreach ($dirThumbs as $slug => [$label, $path]) {
            if (! $path && $pool->isNotEmpty()) { $dirThumbs[$slug] = [$label, $pool[$n++ % $pool->count()]]; }
        }
    }
    $logo = \App\Models\Media::forPath($site['logo'] ?? null);
    $logoSrc = $logo ? $logo->url(min(480, max($logo->widths))) : asset('images/stagit/logo-min.png');
@endphp
<header class="sticky top-0 z-40 bg-brand-navy shadow-md" x-data="{ mobile: false, open: null }" @keydown.escape="open = null; mobile = false">
    <div class="mx-auto flex max-w-[1170px] items-center justify-between gap-4 px-4 py-2 lg:items-end lg:py-[9px]">
        <a href="{{ url('/') }}" class="shrink-0" aria-label="{{ $site['brand_name'] }} home">
            <img src="{{ $logoSrc }}" alt="{{ $site['brand_name'] }}, {{ $site['tagline'] ?? '' }}" width="220" height="58" class="h-12 w-auto lg:h-[70px]">
        </a>

        <nav aria-label="Main" class="stg-nav hidden items-center lg:-mr-4 lg:flex lg:pb-3">
            <a href="{{ url('/') }}">Home</a>
            @if($mega)
            <div @mouseenter="open = 'p'" @mouseleave="open = null">
                <button type="button" :aria-expanded="open === 'p'" aria-haspopup="true" @click="open = open === 'p' ? null : 'p'" @focusin="open = 'p'">Packages <span class="caret"></span></button>
                <div x-cloak x-show="open === 'p'" x-transition.opacity.duration.150ms class="stg-mega absolute inset-x-0 top-full z-50">
                    <div class="mx-auto grid max-w-[1170px] gap-6 px-4 py-6 lg:grid-cols-[repeat(3,minmax(0,1fr))_15rem]">
                        @foreach($packages as [$label, $href, $items, $all])
                            <div>
                                <a href="{{ $href }}" class="stg-mega-head">{{ $label }}</a>
                                <ul class="mt-2 space-y-1">
                                    @foreach($items as [$n, $u, $img])
                                        <li><a href="{{ $u }}" class="stg-mega-item">
                                            <span class="stg-mega-thumb">@if($img)<x-picture :path="$img" :alt="''" sizes="56px" class="h-full w-full object-cover"/>@endif</span>
                                            <span>{{ $n }}</span></a></li>
                                    @endforeach
                                </ul>
                                <a href="{{ $href }}" class="stg-mega-all">{{ $all }} &rarr;</a>
                            </div>
                        @endforeach
                        <div class="stg-mega-side">
                            <a href="{{ route('travel-styles.index') }}" class="stg-mega-head">Browse by activity</a>
                            <ul class="mt-2 grid grid-cols-1 gap-y-0.5">
                                @foreach($styles as $st)<li><a href="{{ route('travel-styles.show', $st->slug) }}" class="stg-mega-item !px-0 !py-0.5"><span class="stg-mega-thumb !h-8 !w-11">@if($st->image)<x-picture :path="$st->image" :alt="''" sizes="44px" class="h-full w-full object-cover"/>@endif</span><span>{{ $st->name }}</span></a></li>@endforeach
                            </ul>
                            <button type="button" class="btn btn-primary mt-4 w-full" @click="open = null; $store.modal.show()">Get a free quote</button>
                        </div>
                    </div>
                </div>
            </div>
            @else
            <div class="relative" @mouseenter="open = 'p'" @mouseleave="open = null">
                <button type="button"  :aria-expanded="open === 'p'" @click="open = open === 'p' ? null : 'p'">Packages <span class="caret"></span></button>
                <div x-cloak x-show="open === 'p'" class="stg-drop absolute left-0 top-full z-50 grid w-[34rem] grid-cols-3 gap-2 p-3">
                    @foreach($packages as [$label, $href, $items, $all])
                        <div>
                            <a href="{{ $href }}" class="!px-1 font-bold">{{ $label }}</a>
                            @foreach($items as [$n, $u])<a href="{{ $u }}" class="!px-1 !py-0.5 !text-[.8rem]">{{ $n }}</a>@endforeach
                            <a href="{{ $href }}" class="!px-1 !py-0.5 !text-[.8rem] font-bold !text-[#20a2ee]">{{ $all }}</a>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif
            @if($mega)
            <div @mouseenter="open = 'a'" @mouseleave="open = null">
                <button type="button" :aria-expanded="open === 'a'" aria-haspopup="true" @click="open = open === 'a' ? null : 'a'" @focusin="open = 'a'">About Us <span class="caret"></span></button>
                <div x-cloak x-show="open === 'a'" x-transition.opacity.duration.150ms class="stg-mega absolute inset-x-0 top-full z-50">
                    <div class="mx-auto grid max-w-[1170px] gap-6 px-4 py-6 lg:grid-cols-[1fr_15rem]">
                        <ul class="grid gap-2 sm:grid-cols-2">
                            @foreach($about as [$n, $u, $d, $ic, $ph])
                                <li><a href="{{ $u }}" class="stg-mega-card"><span class="stg-mega-thumb {{ $ph ? '' : 'ico' }}">@if($ph)<x-picture :path="$ph" :alt="''" sizes="56px" class="h-full w-full object-cover"/>@else<x-icon :name="$ic" class="size-5"/>@endif</span><span class="stg-mega-txt"><b>{{ $n }}</b><span>{{ $d }}</span></span></a></li>
                            @endforeach
                        </ul>
                        <div class="stg-mega-side">
                            <span class="stg-mega-head">Plan your stag</span>
                            <p class="mt-2 text-sm leading-snug text-[#1b2a3d]">Tell us what you have in mind and we will send you a quote.</p>
                            <button type="button" class="btn btn-primary mt-4 w-full" @click="open = null; $store.modal.show()">Get a free quote</button>
                        </div>
                    </div>
                </div>
            </div>
            @else
            <div class="relative" @mouseenter="open = 'a'" @mouseleave="open = null">
                <button type="button" class="" :aria-expanded="open === 'a'" @click="open = open === 'a' ? null : 'a'">About Us <span class="caret"></span></button>
                <div x-cloak x-show="open === 'a'" class="stg-drop absolute left-0 top-full z-50 min-w-[13rem] py-2">
                    @foreach($about as [$n, $u, $_d])<a href="{{ $u }}">{{ $n }}</a>@endforeach
                </div>
            </div>
            @endif
            @if($mega)
            @if($dirs->isNotEmpty())
                <div @mouseenter="open = 'd'" @mouseleave="open = null">
                    <button type="button" :aria-expanded="open === 'd'" aria-haspopup="true" @click="open = open === 'd' ? null : 'd'" @focusin="open = 'd'">Directory <span class="caret"></span></button>
                    <div x-cloak x-show="open === 'd'" x-transition.opacity.duration.150ms class="stg-mega absolute inset-x-0 top-full z-50">
                        <div class="mx-auto max-w-[1170px] px-4 py-6">
                            <div class="flex items-end justify-between gap-4">
                                <a href="{{ url('/directories') }}" class="stg-mega-head flex-1">Stag party directory</a>
                            </div>
                            <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-0.5 sm:grid-cols-3 lg:grid-cols-5">
                                @foreach($dirs as $d)@php([$dl, $dp] = $dirThumbs[$d->slug])<li><a href="{{ url('/'.$d->slug) }}" class="stg-mega-item stg-mega-dir"><span class="stg-mega-thumb">@if($dp)<x-picture :path="$dp" :alt="''" sizes="72px" class="h-full w-full object-cover"/>@else<img src="{{ asset('images/stagit/stag-party-ireland-400x250.jpg') }}" alt="" width="72" height="45" loading="lazy" class="h-full w-full object-cover">@endif</span><span>{{ $dl }}</span></a></li>@endforeach
                            </ul>
                            <a href="{{ url('/directories') }}" class="stg-mega-all !px-0">All directories &rarr;</a>
                        </div>
                    </div>
                </div>
            @else
                <a href="{{ url('/directories') }}">Directory</a>
            @endif
            @else
            @if($dirs->isNotEmpty())
                <div class="relative" @mouseenter="open = 'd'" @mouseleave="open = null">
                    <button type="button" class="" :aria-expanded="open === 'd'" @click="open = open === 'd' ? null : 'd'">Directory <span class="caret"></span></button>
                    <div x-cloak x-show="open === 'd'" class="stg-drop absolute right-0 top-full z-50 grid w-[30rem] grid-cols-3 gap-x-2 p-3">
                        @foreach($dirs as $d)<a href="{{ url('/'.$d->slug) }}" class="!px-1 !py-0.5 !text-[.8rem]">{{ ucwords(str_replace('-', ' ', preg_replace('/-directory$/', '', $d->slug))) }}</a>@endforeach
                    </div>
                </div>
            @else
                <a href="{{ url('/directories') }}">Directory</a>
            @endif
            @endif
            <a href="https://my-stagit.ie" rel="noopener">Login &amp; Pay</a>
            @if($mega)
            <div @mouseenter="open = 'c'" @mouseleave="open = null">
                <button type="button" :aria-expanded="open === 'c'" aria-haspopup="true" @click="open = open === 'c' ? null : 'c'" @focusin="open = 'c'">Contact Us <span class="caret"></span></button>
                <div x-cloak x-show="open === 'c'" x-transition.opacity.duration.150ms class="stg-mega absolute inset-x-0 top-full z-50">
                    <div class="mx-auto max-w-[1170px] px-4 py-6">
                        <ul class="grid gap-2 sm:grid-cols-3">
                            @foreach($contact as [$n, $u, $d, $ic])
                                <li><a href="{{ $u }}" class="stg-mega-card"><span class="stg-mega-thumb ico"><x-icon :name="$ic" class="size-5"/></span><span class="stg-mega-txt"><b>{{ $n }}</b><span>{{ $d }}</span></span></a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
            @else
            <div class="relative" @mouseenter="open = 'c'" @mouseleave="open = null">
                <button type="button" class="" :aria-expanded="open === 'c'" @click="open = open === 'c' ? null : 'c'">Contact Us <span class="caret"></span></button>
                <div x-cloak x-show="open === 'c'" class="stg-drop absolute right-0 top-full z-50 min-w-[12rem] py-2">
                    @foreach($contact as [$n, $u, $_d])<a href="{{ $u }}">{{ $n }}</a>@endforeach
                </div>
            </div>
            @endif
        </nav>

        <button type="button" class="btn btn-primary btn-sm ml-auto lg:hidden" @click="$store.modal.show()">Enquire now</button>
        <button type="button" class="grid size-11 place-items-center text-[#20a2ee] lg:hidden" :aria-expanded="mobile" aria-controls="mobile-menu" aria-label="Toggle navigation" @click="mobile = !mobile">
            <svg viewBox="0 0 24 24" class="size-7" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path x-show="!mobile" d="M3 6h18M3 12h18M3 18h18"/><path x-cloak x-show="mobile" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    <nav id="mobile-menu" x-cloak x-show="mobile" aria-label="Mobile" class="max-h-[80vh] overflow-y-auto bg-brand-blue lg:hidden">
        <ul class="text-white">
            <li><a class="block bg-[#25bdee] px-3 py-2.5 text-lg font-bold uppercase" href="{{ url('/') }}">Home</a></li>
            @foreach($packages as [$label, $href, $items, $all])
                <li><a class="block bg-[#25bdee] px-3 py-2.5 text-lg font-bold uppercase" href="{{ $href }}">{{ $label }}</a></li>
            @endforeach
            @foreach($about as [$n, $u, $_d])<li><a class="block bg-[#25bdee] px-3 py-2.5 text-lg font-bold uppercase" href="{{ $u }}">{{ $n }}</a></li>@endforeach
            <li><a class="block bg-[#25bdee] px-3 py-2.5 text-lg font-bold uppercase" href="{{ url('/directories') }}">Directory</a></li>
            <li><a class="block bg-[#25bdee] px-3 py-2.5 text-lg font-bold uppercase" href="https://my-stagit.ie" rel="noopener">Login &amp; Pay</a></li>
            @foreach($contact as [$n, $u, $_d])<li><a class="block bg-[#25bdee] px-3 py-2.5 text-lg font-bold uppercase" href="{{ $u }}">{{ $n }}</a></li>@endforeach
            <li class="p-3"><button type="button" class="btn btn-primary w-full" @click="mobile = false; $store.modal.show()">Enquire now</button></li>
        </ul>
    </nav>
</header>
