<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Design Systems Workshop',
            'description' => 'A hands-on workshop about building a small design system with accessible components.',
            'category' => 'technology',
            'starts_at' => now()->addWeeks(2)->format('Y-m-d\TH:i'),
            'venue' => 'Engineering Hub, Level 2',
            'capacity' => 40,
            'status' => 'published',
        ], $overrides);
    }

    public function test_organizer_index_paginates_eight_events_per_page(): void
    {
        Event::factory()->count(10)->create(['starts_at' => now()->addMonth()]);

        $this->get(route('organizer.events.index'))
            ->assertOk()
            ->assertViewHas('events', fn ($events) => $events->count() === 8 && $events->total() === 10);
    }

    public function test_organizer_index_filters_by_status_and_search_and_keeps_the_query_string(): void
    {
        Event::factory()->create(['title' => 'Robotics Showcase', 'status' => 'published']);
        Event::factory()->create(['title' => 'Draft Robotics Plan', 'status' => 'draft']);

        $response = $this->get(route('organizer.events.index', ['q' => 'robotics', 'status' => 'draft']));

        $response->assertOk()
            ->assertSee('Draft Robotics Plan')
            ->assertDontSee('Robotics Showcase')
            ->assertViewHas('events', fn ($events) => $events->total() === 1);
    }

    public function test_organizer_create_page_renders_the_form(): void
    {
        $this->get(route('organizer.events.create'))
            ->assertOk()
            ->assertSee('Create an event')
            ->assertSee('name="starts_at"', false);
    }

    public function test_store_creates_the_event_with_a_generated_slug_and_flashes_a_message(): void
    {
        $this->post(route('organizer.events.store'), $this->payload())
            ->assertRedirect()
            ->assertSessionHas('status');

        $event = Event::query()->sole();

        $this->assertSame('Design Systems Workshop', $event->title);
        $this->assertSame('design-systems-workshop', $event->slug);
        $this->assertSame(40, $event->capacity);
    }

    public function test_store_rejects_missing_and_invalid_fields(): void
    {
        $this->post(route('organizer.events.store'), [])
            ->assertSessionHasErrors(['title', 'description', 'category', 'starts_at', 'venue', 'capacity', 'status']);

        $this->post(route('organizer.events.store'), $this->payload([
            'capacity' => 0,
            'category' => 'gardening',
            'status' => 'archived',
        ]))->assertSessionHasErrors(['capacity', 'category', 'status']);

        $this->assertSame(0, Event::query()->count());
    }

    public function test_store_rejects_a_start_date_in_the_past(): void
    {
        $this->post(route('organizer.events.store'), $this->payload([
            'starts_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('starts_at');

        $this->assertSame(0, Event::query()->count());
    }

    public function test_store_redirects_back_with_old_input_when_validation_fails(): void
    {
        $this->from(route('organizer.events.create'))
            ->post(route('organizer.events.store'), $this->payload(['venue' => '']))
            ->assertRedirect(route('organizer.events.create'))
            ->assertSessionHasInput('title', 'Design Systems Workshop');

        $this->get(route('organizer.events.create'))
            ->assertOk()
            ->assertSee('value="Design Systems Workshop"', false);
    }

    public function test_organizer_show_lists_the_latest_registrations(): void
    {
        $event = Event::factory()->create(['capacity' => 20]);
        Registration::factory()->for($event)->create(['name' => 'Aisha Rahman']);

        $this->get(route('organizer.events.show', $event))
            ->assertOk()
            ->assertSee('Aisha Rahman')
            ->assertSee('Latest registrations');
    }

    public function test_edit_page_is_prefilled_with_the_stored_values(): void
    {
        $event = Event::factory()->create(['title' => 'Robotics Showcase', 'capacity' => 30]);

        $this->get(route('organizer.events.edit', $event))
            ->assertOk()
            ->assertSee('value="Robotics Showcase"', false)
            ->assertSee('value="30"', false);
    }

    public function test_update_saves_changes_and_flashes_a_message(): void
    {
        $event = Event::factory()->create(['capacity' => 30, 'slug' => 'design-systems-workshop']);
        $originalSlug = $event->slug;

        $this->put(route('organizer.events.update', $event), $this->payload([
            'title' => 'Design Systems Workshop (evening)',
            'capacity' => 55,
        ]))->assertRedirect(route('organizer.events.show', $event))->assertSessionHas('status');

        $event->refresh();

        $this->assertSame('Design Systems Workshop (evening)', $event->title);
        $this->assertSame(55, $event->capacity);
        // The slug is generated once on create, so existing links keep working.
        $this->assertSame($originalSlug, $event->slug);
    }

    public function test_update_rejects_a_capacity_below_the_places_already_taken(): void
    {
        $event = Event::factory()->create(['capacity' => 10]);
        Registration::factory()->count(4)->for($event)->create();

        $this->put(route('organizer.events.update', $event), $this->payload(['capacity' => 3]))
            ->assertSessionHasErrors('capacity');

        $this->assertSame(10, $event->fresh()->capacity);
    }

    public function test_destroy_deletes_the_event_and_cascades_to_registrations(): void
    {
        $event = Event::factory()->create();
        Registration::factory()->count(3)->for($event)->create();

        $this->delete(route('organizer.events.destroy', $event))
            ->assertRedirect(route('organizer.events.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_a_get_request_to_the_event_url_shows_it_and_does_not_delete_it(): void
    {
        $event = Event::factory()->create();

        $this->get(route('organizer.events.show', $event))->assertOk();

        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }
}
