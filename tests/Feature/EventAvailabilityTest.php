<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_the_remaining_places_for_a_published_event(): void
    {
        $event = Event::factory()->create(['capacity' => 10, 'starts_at' => now()->addWeek()]);
        Registration::factory()->count(3)->for($event)->create();

        $this->getJson(route('events.availability', $event))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJson([
                'event_id' => $event->id,
                'capacity' => 10,
                'taken' => 3,
                'remaining' => 7,
                'availability' => 'open',
            ]);
    }

    public function test_a_full_event_reports_zero_remaining(): void
    {
        $event = Event::factory()->create(['capacity' => 2, 'starts_at' => now()->addWeek()]);
        Registration::factory()->count(2)->for($event)->create();

        $this->getJson(route('events.availability', $event))
            ->assertOk()
            ->assertJson(['remaining' => 0, 'availability' => 'full']);
    }

    public function test_the_reply_is_not_cached(): void
    {
        $event = Event::factory()->create(['capacity' => 5, 'starts_at' => now()->addWeek()]);

        $this->getJson(route('events.availability', $event))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_an_unknown_event_returns_a_json_404(): void
    {
        $this->getJson('/api/events/999999/availability')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_an_unpublished_event_is_not_exposed(): void
    {
        $draft = Event::factory()->draft()->create();

        $this->getJson(route('events.availability', $draft))->assertNotFound();
    }

    public function test_the_endpoint_rejects_a_non_numeric_identifier(): void
    {
        $this->getJson('/api/events/sunrise-hackathon/availability')->assertNotFound();
    }
}
