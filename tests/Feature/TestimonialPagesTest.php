<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Destination;
use App\Models\Testimonial;
use App\Models\TourType;
use App\Models\TravelStyle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Testimonials tied to a destination / tour type / travel style show on that page; everything else shows general ones. */
class TestimonialPagesTest extends TestCase
{
    use RefreshDatabase;

    private function review(string $quote, array $links = []): Testimonial
    {
        return Testimonial::forceCreate(['name' => 'Guest', 'quote' => $quote, 'is_active' => true, 'is_placeholder' => false, 'sort' => 0] + $links);
    }

    public function test_each_page_gets_its_own_reviews_and_general_pages_the_general_ones(): void
    {
        $this->seedContent();
        Testimonial::query()->delete();
        $galway = Destination::where('slug', 'galway')->firstOrFail();
        $type = TourType::where('is_active', true)->firstOrFail();
        $style = TravelStyle::where('is_active', true)->firstOrFail();

        $this->review('General review text.');
        $this->review('Galway review text.', ['destination_id' => $galway->id]);
        $this->review('Tour type review text.', ['tour_type_id' => $type->id]);
        $this->review('Style review text.', ['travel_style_id' => $style->id]);

        $quotes = fn ($list) => $list->pluck('quote')->all();
        $this->assertSame(['Galway review text.'], $quotes(Testimonial::forPage('destination_id', $galway->id)));
        $this->assertSame(['Tour type review text.'], $quotes(Testimonial::forPage('tour_type_id', $type->id)));
        $this->assertSame(['Style review text.'], $quotes(Testimonial::forPage('travel_style_id', $style->id)));
        $this->assertSame(['General review text.'], $quotes(Testimonial::forPage()));
        // a destination with no reviews of its own falls back to the general ones
        $other = Destination::where('id', '!=', $galway->id)->firstOrFail();
        $this->assertSame(['General review text.'], $quotes(Testimonial::forPage('destination_id', $other->id)));
        // the testimonials page lists them all
        $this->get('/testimonials')->assertOk()->assertSee('General review text.');
    }

    public function test_general_pages_use_every_review_when_none_are_general(): void
    {
        $this->seedContent();
        Testimonial::query()->delete();
        $this->review('Only a Galway review.', ['destination_id' => Destination::where('slug', 'galway')->value('id')]);

        $this->assertSame(['Only a Galway review.'], Testimonial::forPage()->pluck('quote')->all());
    }

    public function test_admin_can_tie_a_review_to_a_destination_tour_type_and_style(): void
    {
        $this->seedContent();
        $admin = AdminUser::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'correct-horse-battery']);
        $galway = Destination::where('slug', 'galway')->firstOrFail();

        $this->actingAs($admin, 'admin')->get('/admin/testimonials/create')->assertOk()->assertSee('What is this review about?')->assertSee($galway->name);

        $this->actingAs($admin, 'admin')->post('/admin/testimonials', [
            'name' => 'Real Guest', 'quote' => 'Loved Galway.', 'destination_id' => $galway->id, 'tour_type_id' => '', 'travel_style_id' => '', 'is_active' => '1',
        ])->assertRedirect('/admin/testimonials');

        $t = Testimonial::where('name', 'Real Guest')->firstOrFail();
        $this->assertSame($galway->id, $t->destination_id);
        $this->assertNull($t->tour_type_id);
        $this->actingAs($admin, 'admin')->get('/admin/testimonials')->assertOk()->assertSee($galway->name);

        // Clearing the dropdown makes it general again.
        $this->actingAs($admin, 'admin')->put("/admin/testimonials/{$t->id}", ['name' => 'Real Guest', 'quote' => 'Loved Galway.', 'destination_id' => '', 'is_active' => '1'])->assertRedirect();
        $this->assertNull($t->fresh()->destination_id);

        $this->actingAs($admin, 'admin')->post('/admin/testimonials', ['name' => 'X', 'quote' => 'Y', 'destination_id' => 99999])->assertSessionHasErrors('destination_id');
    }
}
