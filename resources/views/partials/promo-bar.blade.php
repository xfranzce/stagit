{{-- The orange bar at the bottom right of every stagit.ie page ("Which stag party suits your stag's personality best?"). It links to the
     source's /package-form/ quiz, which is not copied, so here it opens the quote form. The cross closes it for this visit. --}}
<div x-data="{ shown: !sessionStorage.getItem('stgPromoClosed') }" x-show="shown" x-cloak
     class="fixed bottom-0 right-0 z-30 hidden w-[41.5rem] max-w-full items-center bg-[#ffa500] py-3 pl-5 pr-9 shadow-[0_-2px_10px_rgb(0_0_0/0.25)] md:flex" role="complementary" aria-label="Find your package">
    <button type="button" class="flex flex-1 items-center gap-4 text-left" @click="$store.modal.show()">
        <img src="{{ asset('images/stagit/ireland-flag-min1.jpeg') }}" alt="" width="60" height="42" class="h-[42px] w-[60px] shrink-0 object-cover">
        <span class="text-[.95rem] font-bold uppercase tracking-[.08em] text-[#2f5fa8]">Which stag party suits your stag’s personality best?</span>
    </button>
    <button type="button" class="absolute right-2 top-1 text-xl leading-none text-[#2f5fa8]" aria-label="Close" @click="shown = false; sessionStorage.setItem('stgPromoClosed', '1')">&times;</button>
</div>
