<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MegaMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_photo_mega_menu_shows_on_the_new_home_page_only(): void
    {
        $this->seedContent();

        $this->get('/home-new')->assertOk()->assertSee('stg-mega-head', false)->assertSee('Browse by activity')->assertSee('class="stg-mega-card"', false);
        $this->get('/')->assertOk()->assertDontSee('class="stg-mega-head', false)->assertDontSee('Browse by activity')->assertDontSee('class="stg-mega-card"', false);
    }
}
