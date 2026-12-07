<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RegistrationSeeder extends Seeder
{
    /**
     * Registrations per event slug. Counts are capped by the event capacity, so the
     * language café ends up full and two events end up almost full.
     *
     * @var array<string, int>
     */
    private const PLAN = [
        'sunrise-hackathon' => 45,
        'autumn-careers-fair' => 190,
        'courtyard-music-night' => 12,
        'robotics-lab-open-day' => 22,
        'research-poster-session' => 30,
        'startup-pitch-night' => 74,
        'film-society-marathon' => 8,
        'campus-5k-fun-run' => 120,
        'language-exchange-cafe' => 40,
        'library-study-skills-workshop' => 49,
        'volunteer-fair' => 57,
        'winter-concert' => 310,
    ];

    public function run(): void
    {
        foreach (self::PLAN as $slug => $wanted) {
            $event = Event::query()->where('slug', $slug)->first();

            if ($event === null) {
                continue;
            }

            $target = min($wanted, $event->capacity);
            $existing = $event->registrations()->count();

            if ($existing >= $target) {
                continue;
            }

            $rows = [];

            for ($i = $existing + 1; $i <= $target; $i++) {
                $rows[] = [
                    'event_id' => $event->id,
                    'name' => fake()->name(),
                    'email' => sprintf('student-%d-%03d@campus.example.edu', $event->id, $i),
                    'attendance_mode' => fake()->randomElement(Registration::ATTENDANCE_MODES),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('registrations')->insert($chunk);
            }
        }
    }
}
