{{-- Footer copied from stagit.ie (2026-12-22): blue bar, footer menu, company details, copyright. --}}
@php $tel = preg_replace('/[^+\d]/', '', $site['phone'] ?? ''); @endphp
<footer data-site-footer class="bg-brand-blue-dark text-white">
    <div class="mx-auto grid max-w-[1170px] gap-8 px-5 py-10 text-sm sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <img src="{{ asset('images/stagit/logo-min.png') }}" alt="{{ $site['brand_name'] }}" width="200" height="53" class="h-12 w-auto" loading="lazy">
            <p class="mt-3 leading-7">{{ $site['footer_text'] ?? '' }}</p>
        </div>
        <nav aria-label="Footer">
            <p class="mb-2 text-base font-bold uppercase tracking-wider">Stagit</p>
            <ul class="space-y-1.5 uppercase">
                <li><a class="hover:underline" href="{{ url('/') }}">Stagit Party</a></li>
                <li><a class="hover:underline" href="https://henit.ie" rel="noopener">Henit Hen Parties</a></li>
                <li><a class="hover:underline" href="{{ url('/stag-party-ideas') }}">Stag Party Ideas</a></li>
                <li><a class="hover:underline" href="{{ route('tours.show', 'ireland') }}">Stag Party Ireland</a></li>
                <li><a class="hover:underline" href="{{ route('tours.show', 'uk') }}">Stag Party Locations UK</a></li>
                <li><a class="hover:underline" href="{{ route('blog.index') }}">Blog</a></li>
            </ul>
        </nav>
        <nav aria-label="Legal">
            <p class="mb-2 text-base font-bold uppercase tracking-wider">Information</p>
            <ul class="space-y-1.5 uppercase">
                <li><a class="hover:underline" href="{{ route('about') }}">About Us</a></li>
                <li><a class="hover:underline" href="{{ route('contact') }}">Contact Us</a></li>
                <li><a class="hover:underline" href="{{ route('privacy') }}">Privacy Policy</a></li>
                <li><a class="hover:underline" href="{{ route('terms') }}">Terms and Conditions</a></li>
                <li><a class="hover:underline" href="{{ route('credits') }}">Photo credits</a></li>
            </ul>
        </nav>
        <div>
            <p class="mb-2 text-base font-bold uppercase tracking-wider">Company details</p>
            <ul class="space-y-1.5 leading-6">
                @if(!empty($site['company_name']))<li>{{ $site['company_name'] }}</li>@endif
                <li>Company No. 471827 &middot; VAT IE9832472m</li>
                @if(!empty($site['address']))<li>{{ $site['address'] }}</li>@endif
                @if($tel)<li><a class="underline" href="tel:{{ $tel }}">{{ $site['phone_display'] ?: $site['phone'] }}</a></li>@endif
                @if(!empty($site['email']))<li><a class="underline" href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a></li>@endif
                <li>Mon-Fri 9:00am-5:30pm</li>
            </ul>
            <p class="mt-3 flex items-center gap-2 font-bold uppercase"><img src="{{ asset('images/stagit/safe-secure-icon.png') }}" alt="" width="28" height="28" class="size-7" loading="lazy"> Safe &amp; Secure</p>
        </div>
    </div>
    <div class="bg-brand-navy py-3 text-center text-xs uppercase tracking-wider">
        <p>&copy; {{ strtoupper($site['brand_name']) }}.IE {{ date('Y') }}</p>
    </div>
</footer>
