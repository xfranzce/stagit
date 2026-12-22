<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Package;
use App\Models\Post;
use App\Models\Testimonial;
use App\Support\Seo;

/** Unlisted redesign of the home page (/home-new): same content and data as the home page, modern layout. Noindex, not in menus or sitemap. */
class HomeNewController extends Controller
{
    public function __invoke()
    {
        $slugs = ['carrick-on-shannon', 'galway', 'kilkenny', 'cork', 'dublin', 'belfast'];
        $dests = Destination::active()->whereIn('slug', $slugs)->get()->sortBy(fn ($d) => array_search($d->slug, $slugs))->values();
        $dests = Destination::withListedCounts($dests);

        $galway = Destination::where('slug', 'galway')->first();
        $packages = Package::published()->when($galway, fn ($q) => $q->where('destination_id', $galway->id))
            ->where('best_seller', true)->get()->unique('title')->take(6);
        if ($packages->count() < 3) {
            $packages = Package::published()->where('best_seller', true)->limit(6)->get();
        }

        return view('home-new', [
            'dests' => $dests,
            'packages' => $packages,
            'testimonials' => Testimonial::active()->get()->filter(fn ($t) => mb_strlen($t->quote) >= 120 && mb_strlen($t->quote) <= 380)->shuffle()->take(5)->values(),
            'posts' => Post::published()->whereIn('slug', [
                'discover-the-charm-of-courtyard-apartments-in-carrick-on-shannon',
                'stag-party-activities-in-galway',
                'strike-up-the-fun-exploring-galway-bowling-scene',
            ])->orderBy('id')->get(),
            'destinationCount' => Destination::active()->count(),
            'seo' => Seo::make('Stagit.ie: new home page design (preview)', 'Preview of the redesigned home page.', ['noindex' => true, 'canonical' => route('home')]),
        ]);
    }
}
