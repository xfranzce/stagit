<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeNewTest extends TestCase
{
    use RefreshDatabase;

    public function test_redesign_preview_is_noindex_and_hidden_from_robots(): void
    {
        $this->seedContent();
        $this->get('/home-new')->assertOk()->assertSee('noindex', false)->assertSee('Plan the stag party');
        $this->get('/robots.txt')->assertSee('Disallow: /home-new');
        $this->get('/sitemap.xml')->assertDontSee('home-new');
    }
}
