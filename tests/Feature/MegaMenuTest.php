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

    public function test_directory_menu_labels_are_tidy_and_every_item_has_a_photo(): void
    {
        $this->seedContent();
        foreach (['carrick-on-shannon', 'uk', 'carlow'] as $slug) {
            \App\Models\Page::create(['key' => $slug.'-d', 'slug' => $slug.'-directory', 'title' => $slug]);
        }

        $html = $this->get('/home-new')->assertOk()->getContent();
        $this->assertStringContainsString('Carrick on Shannon', $html);
        $this->assertStringContainsString('<span>UK</span>', $html);
        preg_match_all('/class="stg-mega-item stg-mega-dir">(.*?)<\/a>/s', $html, $m);
        $this->assertCount(3, $m[1]);
        foreach ($m[1] as $item) {
            $this->assertStringContainsString('<img', $item);
            $this->assertStringNotContainsString('<svg', $item);
        }
    }
}
