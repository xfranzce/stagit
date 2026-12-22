{{-- "Why Choose Us" sidebar box, as on stagit.ie. --}}
<div class="stg-side">
    <h4 class="t">Why Choose Us</h4>
    <ul class="inner space-y-4">
        @foreach([['Online Payments', 'Everybody pays online, No Money chasing.'], ['Group System', 'Handle Invites, Itinerary.'], ['We Win Awards', 'See our Awards.'], ['Financial Protection', 'Your Money is safe with us.']] as [$t, $d])
            <li class="flex gap-3"><span class="mt-1 grid size-9 shrink-0 place-items-center rounded-full border-2 border-brand-blue text-brand-blue" aria-hidden="true"><x-icon name="shield" class="size-4"/></span><span><b class="block text-[.8rem]">{{ $t }}</b>{{ $d }}</span></li>
        @endforeach
    </ul>
</div>
