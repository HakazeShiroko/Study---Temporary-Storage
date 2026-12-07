<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_event_list_shows_only_published_and_upcoming_events(): void
    {
        Event::factory()->create(['title' => 'Visible Showcase', 'starts_at' => now()->addWeek()]);
        Event::factory()->create(['title' => 'Old Showcase', 'starts_at' => now()->subWeek()]);
        Event::factory()->draft()->create(['title' => 'Draft Showcase', 'starts_at' => now()->addWeek()]);
        Event::factory()->cancelled()->create(['title' => 'Cancelled Showcase', 'starts_at' => now()->addWeek()]);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Visible Showcase')
            ->assertDontSee('Old Showcase')
            ->assertDontSee('Draft Showcase')
            ->assertDontSee('Cancelled Showcase');
    }

    public function test_the_event_list_filters_by_search_text(): void
    {
        Event::factory()->create(['title' => 'Robotics Showcase', 'starts_at' => now()->addWeek()]);
        Event::factory()->create(['title' => 'Poetry Evening', 'starts_at' => now()->addWeek()]);

        $this->get(route('events.index', ['q' => 'robot']))
            ->assertOk()
            ->assertSee('Robotics Showcase')
            ->assertDontSee('Poetry Evening');
    }

    public function test_the_event_list_filters_by_category(): void
    {
        Event::factory()->create(['title' => 'Robotics Showcase', 'category' => 'technology', 'starts_at' => now()->addWeek()]);
        Event::factory()->create(['title' => 'Poetry Evening', 'category' => 'culture', 'starts_at' => now()->addWeek()]);

        $this->get(route('events.index', ['category' => 'culture']))
            ->assertOk()
            ->assertSee('Poetry Evening')
            ->assertDontSee('Robotics Showcase');
    }

    public function test_the_event_list_filters_by_availability(): void
    {
        $full = Event::factory()->create(['title' => 'Full Workshop', 'capacity' => 1, 'starts_at' => now()->addWeek()]);
        Registration::factory()->for($full)->create();

        Event::factory()->create(['title' => 'Open Workshop', 'capacity' => 10, 'starts_at' => now()->addWeek()]);

        $this->get(route('events.index', ['availability' => 'full']))
            ->assertOk()
            ->assertSee('Full Workshop')
            ->assertDontSee('Open Workshop');

        $this->get(route('events.index', ['availability' => 'available']))
            ->assertOk()
            ->assertSee('Open Workshop')
            ->assertDontSee('Full Workshop');
    }

    public function test_the_event_list_reports_the_number_of_events_found(): void
    {
        Event::factory()->count(3)->create(['starts_at' => now()->addWeek()]);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('data-result-count', false)
            ->assertSee('Showing 3 of 3 events');
    }

    public function test_an_unknown_filter_value_is_ignored_instead_of_failing(): void
    {
        Event::factory()->create(['title' => 'Visible Showcase', 'starts_at' => now()->addWeek()]);

        $this->get(route('events.index', ['category' => 'nonsense', 'availability' => 'nonsense']))
            ->assertOk()
            ->assertSee('Visible Showcase');
    }

    public function test_a_published_event_detail_shows_the_stored_data(): void
    {
        $event = Event::factory()->create([
            'title' => 'Robotics Showcase',
            'venue' => 'Engineering Hub, Level 2',
            'capacity' => 30,
            'starts_at' => now()->addWeek(),
        ]);
        Registration::factory()->count(2)->for($event)->create();

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Robotics Showcase')
            ->assertSee('Engineering Hub, Level 2')
            ->assertSee('28 of 30')
            ->assertSee('Register for this event');
    }

    public function test_draft_and_cancelled_events_are_not_publicly_visible(): void
    {
        $draft = Event::factory()->draft()->create();
        $cancelled = Event::factory()->cancelled()->create();

        $this->get(route('events.show', $draft))->assertNotFound();
        $this->get(route('events.show', $cancelled))->assertNotFound();
    }

    public function test_an_unknown_event_id_returns_the_friendly_404_page(): void
    {
        $this->get('/events/999999')
            ->assertNotFound()
            ->assertSee('We could not find that event');
    }

    public function test_the_event_route_rejects_a_non_numeric_identifier(): void
    {
        $this->get('/events/sunrise-hackathon')->assertNotFound();
    }

    public function test_named_routes_resolve_to_the_expected_urls(): void
    {
        $event = Event::factory()->create();

        $this->assertSame(url('/'), route('events.index'));
        $this->assertSame(url('/events/'.$event->id), route('events.show', $event));
        $this->assertSame(url('/registrations'), route('registrations.store'));
        $this->assertSame(url('/organizer/events'), route('organizer.events.index'));
    }
}
