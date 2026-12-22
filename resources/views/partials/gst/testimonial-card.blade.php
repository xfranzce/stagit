{{-- One testimonial card (red quote corner, round photo, name, date, stars). Vars: $r (Testimonial), $class (width classes), $readMore (optional: long quotes are cut with "Read more") --}}
<figure class="relative shrink-0 overflow-hidden bg-white px-6 pb-8 pt-7 text-center shadow-[4px_6px_14px_rgb(0_0_0/0.18)] {{ $class }}">
    <span class="absolute -right-3 -top-3 grid size-20 place-items-end rounded-bl-full bg-brand-blue pb-4 pr-6 text-3xl font-serif text-white" aria-hidden="true">”</span>
    @if($r->photo)<x-picture :path="$r->photo" :alt="''" sizes="56px" class="mx-auto size-14 rounded-full object-cover"/>@else<span class="mx-auto grid size-14 place-items-center rounded-full bg-brand-sky text-lg font-bold text-brand-blue">{{ mb_substr($r->name, 0, 1) }}</span>@endif
    <figcaption class="mt-3"><span class="block font-bold text-brand-blue">{{ $r->name }}</span>@if($r->source)<span class="block text-sm text-ink-soft">{{ $r->source }}</span>@endif</figcaption>
    <p class="mt-3 text-brand-gold" aria-label="5 out of 5 stars">★★★★★</p>
    @if($readMore ?? false)
        <x-review-text :text="trim($r->quote, '“”'.chr(34).' ')" bp="all" :limit="160" class="mt-3 text-[0.88rem] leading-relaxed text-ink-soft"/>
    @else
        <blockquote class="mt-3 text-[0.88rem] leading-relaxed text-ink-soft">{{ trim($r->quote, '“”" ') }}</blockquote>
    @endif
</figure>
