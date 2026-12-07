<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    protected $model = Registration::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'attendance_mode' => fake()->randomElement(Registration::ATTENDANCE_MODES),
        ];
    }

    public function online(): static
    {
        return $this->state(fn (): array => ['attendance_mode' => 'online']);
    }

    public function inPerson(): static
    {
        return $this->state(fn (): array => ['attendance_mode' => 'in_person']);
    }
}
