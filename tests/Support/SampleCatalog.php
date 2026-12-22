<?php

namespace Tests\Support;

use App\Models\Destination;
use App\Models\Faq;
use App\Models\Package;
use App\Models\Post;
use App\Models\Testimonial;
use App\Models\TourType;
use App\Models\TravelStyle;

/** A tiny stagit-shaped catalogue for the test suite (the real one comes from `php artisan source:import`). */
class SampleCatalog
{
    public static function seed(): void
    {
        $types = [];
        foreach ([['ireland', 'Stag Party Ireland'], ['uk', 'Stag Party UK'], ['world-wide', 'Stag Party Worldwide']] as $i => [$slug, $name]) {
            $types[$slug] = TourType::create(['slug' => $slug, 'name' => $name, 'icon' => 'map', 'summary' => "$name packages.", 'description' => "<p>$name packages.</p>", 'sort' => $i + 1, 'is_active' => true]);
        }
        $dests = [];
        foreach ([['galway', 'Galway'], ['kilkenny', 'Kilkenny'], ['carrick-on-shannon', 'Carrick on Shannon']] as $i => [$slug, $name]) {
            $dests[$slug] = Destination::create(['slug' => $slug, 'name' => $name, 'tagline' => "Stag party in $name", 'summary' => "Stag party in $name.", 'description' => "<p>Stag party in $name.</p>", 'sort' => $i + 1, 'is_active' => true]);
        }
        $styles = [];
        foreach ([['paintballing', 'Paintballing'], ['go-karting', 'Go Karting']] as $i => [$slug, $name]) {
            $styles[$slug] = TravelStyle::create(['slug' => $slug, 'name' => $name, 'tagline' => $name, 'summary' => "$name for stag parties.", 'description' => "<p>$name for stag parties.</p>", 'sort' => $i + 1, 'is_active' => true]);
        }
        foreach ([['paintballing-galway', 'Paintballing – Galway', 'galway', 'paintballing'], ['go-karting-galway', 'Go Karting – Galway', 'galway', 'go-karting'],
            ['paintballing-kilkenny', 'Paintballing – Kilkenny', 'kilkenny', 'paintballing'], ['dodgeball-carrick-on-shannon', 'Dodgeball – Carrick on Shannon', 'carrick-on-shannon', null]] as [$slug, $title, $dest, $style]) {
            $p = Package::create([
                'tour_type_id' => $types['ireland']->id, 'destination_id' => $dests[$dest]->id, 'region' => 'ireland', 'title' => $title, 'slug' => $slug, 'nights' => 1,
                'price_from' => 109, 'currency' => 'EUR', 'summary' => "Stag party package in $title.", 'inclusions' => ['Central Self Catering Apartment', 'Dedicated group website'],
                'pricing' => [['nights' => 1, 'board' => 'Hotel B&B', 'price' => 142], ['nights' => 2, 'board' => 'Hotel B&B', 'price' => 196]],
                'is_published' => true, 'is_sample' => false, 'sort' => 0,
            ]);
            $style && $p->travelStyles()->attach($styles[$style]->id);
        }
        Package::create(['tour_type_id' => $types['uk']->id, 'destination_id' => $dests['galway']->id, 'region' => 'uk', 'title' => 'Bowling – Birmingham', 'slug' => 'bowling-birmingham', 'nights' => 1,
            'price_from' => 99, 'currency' => 'EUR', 'summary' => 'Stag party package in Birmingham.', 'is_published' => true, 'is_sample' => false, 'sort' => 0]);
        Faq::create(['question' => 'How does the quote process work?', 'answer' => 'Fill in the form and we send a quote within 24 hours.', 'sort' => 1]);
        Testimonial::create(['name' => 'Niall M.N', 'quote' => 'Great weekend organised by Stagit.', 'source' => 'stagit.ie', 'is_placeholder' => false, 'is_active' => true, 'sort' => 1]);
        Post::create(['slug' => 'stag-party-games', 'title' => 'Stag Party Games', 'excerpt' => 'Games and challenges to keep the stag party going all weekend long.', 'body' => '<p>Games for the stag party.</p>', 'category' => 'Blog', 'is_published' => true, 'published_at' => now()->subDay()]);
    }
}
