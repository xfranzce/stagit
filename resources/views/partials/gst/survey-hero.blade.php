{{-- The stagit.ie hero: a photo with a dark text box on the left and the "Find the Best Value Stag Party Trip Now!" quiz card
     (orange frame) on the right. Used on the home page and on every inner page. Vars (all optional): $title, $text.
     The page's own H1 sits below the hero (stagit.ie does the same), so the hero text is a div. --}}
@php $homePage = \App\Models\Page::where('key', 'home')->first(); @endphp
<div class="stg-hero">
    <section class="relative mx-auto max-w-[1170px] px-3 pb-6 pt-4 sm:pb-8" aria-label="Find the best value stag party">
        <div class="grid items-center gap-6 lg:grid-cols-[5fr_7fr]">
            <div class="stg-hero-box order-2 hidden lg:order-1 lg:block lg:mt-16">
                <p class="h2">{{ $homePage?->text('hero_heading', 'Compare 100s of Packages to find the') ?? 'Compare 100s of Packages to find the' }} <b>best value</b> Stag Party in Ireland.</p>
                <p class="h4">{{ $homePage?->text('hero_sub', "Our package finder save's the average group 17 euro per person. (180 euro in total)") }}</p>
            </div>
            <div class="relative order-1 lg:order-2">
                <p class="stg-quiz-title mb-3">Find the Best Value <b>Stag Party</b> Trip Now!</p>
                <x-hero-survey/>
            </div>
        </div>
    </section>
</div>
