<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(3), '.');

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1000, 99999),
            'description' => fake()->paragraphs(2, true),
            'category' => fake()->randomElement(Event::CATEGORIES),
            'starts_at' => fake()->dateTimeBetween('+3 days', '+120 days'),
            'venue' => fake()->randomElement([
                'Engineering Hub, Level 3',
                'Great Hall, North Campus',
                'East Courtyard',
                'Library Atrium',
                'Innovation Studio',
                'Sports Track',
            ]),
            'capacity' => fake()->numberBetween(20, 400),
            'status' => 'published',
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => 'draft']);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['status' => 'cancelled']);
    }

    /**
     * Small capacity so a handful of registrations fills the event.
     */
    public function smallCapacity(int $capacity = 5): static
    {
        return $this->state(fn (): array => ['capacity' => $capacity]);
    }
}
