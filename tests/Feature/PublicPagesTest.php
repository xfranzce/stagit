<?php

namespace Tests\Feature;

use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedContent();
    }

    public function test_location_index_pages_list_their_destinations(): void
    {
        $this->get('/tours/ireland')->assertOk()->assertSee('Stag Party Ireland')->assertSee('Galway Stag Party')->assertSee('Kilkenny Stag Party');
        $this->get('/destinations/galway')->assertOk()->assertSee('Galway Stag Party')->assertSee('Paintballing – Galway')->assertSee('Enquire now');
    }

    public function test_sitemap_lists_public_pages_and_excludes_private_ones(): void
    {
        $draft = Package::first();
        $draft->update(['is_published' => false]);
        $hidden = Package::skip(1)->first();
        $hidden->update(['noindex' => true]);
        $listed = Package::where('is_published', true)->where('noindex', false)->first();

        $res = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringContainsString('application/xml', $res->headers->get('Content-Type'));
        $xml = $res->getContent();

        $this->assertStringContainsString('<urlset', $xml);
        $this->assertStringContainsString('<loc>'.url('/').'</loc>', $xml);
        $this->assertStringContainsString(route('packages.index'), $xml);
        $this->assertStringContainsString(route('destinations.show', 'galway'), $xml);
        $this->assertStringContainsString($listed->url(), $xml);
        $this->assertStringNotContainsString($draft->url(), $xml);   // unpublished
        $this->assertStringNotContainsString($hidden->url(), $xml);  // noindex
        $this->assertStringNotContainsString('thank-you', $xml);
        $this->assertStringNotContainsString('/admin', $xml);
        simplexml_load_string($xml) ?: $this->fail('sitemap is not valid XML');
    }

    public function test_robots_blocks_admin_and_thank_you_and_points_to_the_sitemap(): void
    {
        $body = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Disallow: /admin', $body);
        $this->assertStringContainsString('Disallow: /thank-you', $body);
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $body);
    }

    public function test_old_stagit_addresses_redirect(): void
    {
        $this->get('/contact-us')->assertStatus(301)->assertRedirect(route('contact'));
        $this->get('/blog')->assertStatus(301)->assertRedirect(route('blog.index'));
    }

    public function test_page_builder_codes_are_stripped_from_copied_posts(): void
    {
        $this->assertSame('<h3>Day one</h3><p>Text</p>', \App\Support\Shortcodes::strip('<p>[vc_row][vc_column]</p>[vc_toggle title="Day one" open="true"]<p>Text</p>[/vc_toggle][/vc_column][/vc_row]'));
        $this->assertSame('Keep [sic] this', \App\Support\Shortcodes::strip('Keep [sic] this'));
    }

    public function test_every_public_page_renders_with_one_h1_title_description_and_canonical(): void
    {
        $urls = ['/', '/packages', '/about', '/contact', '/terms-and-conditions', '/privacy-policy', '/blogs', '/photo-credits', '/meet-our-team', '/testimonials', '/faqs',
            '/destinations/galway', '/tours/ireland', '/travel-styles/paintballing', '/blogs/stag-party-games', Package::first()->url()];

        foreach ($urls as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), "{$url} must have exactly one H1");
            $this->assertMatchesRegularExpression('/<title>[^<]{5,}<\/title>/', $html, $url);
            $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]{20,}"/', $html, $url);
            $this->assertMatchesRegularExpression('/<link rel="canonical" href="[^"]+"/', $html, $url);
        }
    }

    public function test_header_has_the_stagit_menu(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        foreach (['Packages', 'About Us', 'Directory', 'Login &amp; Pay', 'Contact Us', 'Enquire now', 'Top 5 Ireland', 'How to Book'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->get('/faqs')->assertOk()->assertSee('"@type":"FAQPage"', false);
    }

    public function test_home_has_the_hero_quiz_without_a_destination_dropdown_and_no_faq_markup(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('"@type":"FAQPage"', $html); // the home page shows no FAQs, so it must not declare FAQ markup
        $this->assertStringContainsString('"@type":"TravelAgency"', $html);
        $this->assertStringContainsString('id="quiz-title"', $html); // the quote quiz sits in the hero
        $this->assertStringNotContainsString('id="hero-dest"', $html); // destination dropdown and ticker were removed
        $this->assertStringNotContainsString('Destinations we cover', $html);
        $this->assertStringNotContainsString('googletagmanager.com/gtm.js', $html); // GTM off until an ID is set
    }

    public function test_gtm_snippet_only_appears_when_an_id_is_set(): void
    {
        \App\Models\Setting::put('gtm_id', 'GTM-ABC1234');
        $this->get('/')->assertSee('GTM-ABC1234', false)->assertSee('googletagmanager.com/gtm.js', false);
    }

    public function test_unknown_pages_show_the_custom_404_and_unpublished_packages_are_hidden(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('We could not find that page');
        $p = Package::first();
        $p->update(['is_published' => false]);
        $this->get($p->url())->assertNotFound();
    }

    public function test_package_filters_work_and_filtered_views_are_noindex(): void
    {
        $html = $this->get('/packages?destination=kilkenny')->assertOk()->assertSee('noindex', false)->getContent();
        preg_match('/<main.*<\/main>/s', $html, $m);
        $this->assertStringContainsString('Paintballing – Kilkenny', $m[0]);
        $this->assertStringNotContainsString('Go Karting – Galway', $m[0]);
        $this->get('/packages')->assertOk()->assertDontSee('content="noindex', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
