@props(['package', 'compact' => false])
{{-- Package card, copied from the stagit.ie package grid: purple price boxes (1/2 nights, hotel B&B / self catering), photo, teal name bar,
     tick list, yellow ENQUIRE NOW and teal ACTIVITY INFO buttons. $compact = the home page version (two teal price boxes). --}}
@php
    $grid = collect($package->pricing ?? []);
    $style = $package->relationLoaded('travelStyles') ? $package->travelStyles->first() : $package->travelStyles()->first();
    $infoUrl = $style ? route('travel-styles.show', $style->slug) : $package->url();
    if ($compact) {
        $cells = [
            [$grid->firstWhere('board', 'Self Catering')['price'] ?? $grid->min('price'), null],
            [$grid->where('nights', 2)->min('price') ?? $grid->max('price'), null],
        ];
    }
    $path = $package->coverPath();
    $list = collect($package->inclusions ?? [])->take($compact ? 8 : 12);
@endphp
<article class="stg-pkg relative">
    @if($compact)
        <div class="stg-pkg-prices two">@foreach($cells as [$p, $_])<div><b>&euro;{{ number_format((float) $p) }}</b></div>@endforeach</div>
    @elseif($grid->isNotEmpty())
        <div class="stg-pkg-prices">
            @foreach($grid->take(4) as $cell)
                <div>{{ $cell['nights'] }} Night{{ $cell['nights'] > 1 ? 's' : '' }} From<small>{{ $cell['board'] }}</small><b>&euro;{{ number_format($cell['price']) }}</b></div>
            @endforeach
        </div>
    @endif
    @if($package->best_seller)<img src="{{ asset('images/stagit/seal-icon.png') }}" alt="Best Seller" width="136" height="130" class="absolute left-1/2 z-10 h-auto w-[136px] -translate-x-1/2" style="top:-34px">@endif
    <a href="{{ $package->url() }}" class="block aspect-[3/2] overflow-hidden bg-brand-mist" tabindex="-1" aria-hidden="true">
        @if($path)<x-picture :path="$path" :alt="$package->title" sizes="(min-width: 1024px) 24rem, (min-width: 640px) 45vw, 92vw" class="h-full w-full object-cover"/>@endif
    </a>
    <h3 class="stg-pkg-name !text-[1rem] !font-normal" title="{{ $package->title }}"><a href="{{ $package->url() }}">{{ $package->title }}</a></h3>
    <ul class="stg-pkg-list">@foreach($list as $i)<li>{{ $i }}</li>@endforeach</ul>
    <div class="stg-pkg-actions">
        @if($compact)
            <button type="button" class="stg-pkg-btn y" data-title="Get an instant quote" data-subtitle="{{ $package->title }}"
                    @click="$store.modal.show({form:'package_quote', packageId: {{ $package->id }}, ...$el.dataset})">Get Instant Quote</button>
        @else
            <button type="button" class="stg-pkg-btn y" data-title="Enquire now" data-subtitle="{{ $package->title }}"
                    @click="$store.modal.show({form:'package_quote', packageId: {{ $package->id }}, ...$el.dataset})">Enquire now</button>
            <a href="{{ $infoUrl }}" class="stg-pkg-btn t" aria-label="Activity info: {{ $package->title }}">Activity info</a>
        @endif
    </div>
</article>
