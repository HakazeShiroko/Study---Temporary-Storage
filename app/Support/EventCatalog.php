<?php

namespace App\Support;

/**
 * In-memory event source for Lab 3.
 *
 * The laboratory brief asks for a fictional event array that the controller passes to
 * Blade. Persistence and Eloquent arrive in Lab 4, so this class is the single place
 * that will be replaced by a database repository then.
 */
class EventCatalog
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return self::events();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int|string $id): ?array
    {
        foreach (self::events() as $event) {
            if ($event['id'] === (int) $id) {
                return $event;
            }
        }

        return null;
    }

    /**
     * Identifier list used by the registration form validation rule.
     *
     * @return array<int, int>
     */
    public static function ids(): array
    {
        return array_column(self::events(), 'id');
    }

    /**
     * Timetable shown on the events index.
     *
     * @return array<int, array<string, string>>
     */
    public static function schedule(): array
    {
        return [
            ['time' => '09:00', 'session' => 'Team check-in and kit handover', 'venue' => 'Engineering Hub, Level 3', 'access' => 'Step-free access', 'places' => '40'],
            ['time' => '11:00', 'session' => 'Employer stands open', 'venue' => 'Great Hall, North Campus', 'access' => 'Step-free access, hearing loop', 'places' => '8'],
            ['time' => '13:30', 'session' => 'Portfolio and CV review clinic', 'venue' => 'North Campus, Room 1.14', 'access' => 'Quiet room available', 'places' => '12'],
            ['time' => '16:00', 'session' => 'Hackathon demo showcase', 'venue' => 'Engineering Hub, Atrium', 'access' => 'Step-free access', 'places' => '60'],
            ['time' => '19:30', 'session' => 'Student band sets', 'venue' => 'East Courtyard', 'access' => 'Assisted entry on request', 'places' => 'Waitlist'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function events(): array
    {
        return [
            [
                'id' => 1,
                'slug' => 'sunrise-hackathon',
                'title' => 'Sunrise Hackathon',
                'summary' => 'A twelve-hour build sprint for teams of two to four, with mentors from the School of Computing reviewing every project before the 18:00 showcase.',
                'description' => 'Start with a team, a problem statement and a mentor, then ship something working by the afternoon. Hardware kits, power and lunch are provided; bring your own laptop and charger.',
                'display_date' => 'Friday 24 October, 09:00',
                'starts_at' => '2026-10-24 09:00',
                'venue' => 'Engineering Hub, Level 3',
                'capacity' => 120,
                'places_left' => 40,
                'status' => 'open',
                'format' => 'In person on campus, online demo stream available',
                'access' => 'Step-free access, quiet room on request',
                'image' => 'images/event-hackathon.png',
                'image_alt' => 'Abstract purple grid emblem for the Sunrise Hackathon.',
                'topics' => [
                    'Team formation and a problem statement in the first hour',
                    'Mentor checkpoints at 11:00, 14:00 and 16:00',
                    'A six-minute demo for every team at the 18:00 showcase',
                ],
            ],
            [
                'id' => 2,
                'slug' => 'autumn-careers-fair',
                'title' => 'Autumn Careers Fair',
                'summary' => 'Twenty-four employers, portfolio reviews and a short interview clinic. Bring two printed copies of your CV if you want a same-day review.',
                'description' => 'Employers from software, data, infrastructure and product teams are on campus for one day. The clinic runs short practice interviews and gives written feedback you can keep.',
                'display_date' => 'Tuesday 28 October, 11:00',
                'starts_at' => '2026-10-28 11:00',
                'venue' => 'Great Hall, North Campus',
                'capacity' => 200,
                'places_left' => 8,
                'status' => 'almost_full',
                'format' => 'In person on campus only',
                'access' => 'Step-free access, hearing loop, quiet room available',
                'image' => 'images/event-careers.png',
                'image_alt' => 'Abstract amber diamond emblem for the Autumn Careers Fair.',
                'topics' => [
                    'Twenty-four employer stands across two floors',
                    'Portfolio and CV reviews on a first-come basis',
                    'Practice interview clinic with written feedback',
                ],
            ],
            [
                'id' => 3,
                'slug' => 'courtyard-music-night',
                'title' => 'Courtyard Music Night',
                'summary' => 'Three student bands, a low-volume acoustic set and food stalls. Capacity is capped by the courtyard licence, so entry is waitlisted once full.',
                'description' => 'Doors open at 19:00 for the acoustic set. Amplified sets start at 19:45 and finish by 22:00 to respect the courtyard noise limit.',
                'display_date' => 'Thursday 30 October, 19:30',
                'starts_at' => '2026-10-30 19:30',
                'venue' => 'East Courtyard',
                'capacity' => 150,
                'places_left' => 0,
                'status' => 'waitlist',
                'format' => 'In person on campus, no stream',
                'access' => 'Assisted entry on request, level paved surface',
                'image' => 'images/event-music.png',
                'image_alt' => 'Abstract green wave emblem for the Courtyard Music Night.',
                'topics' => [
                    'Acoustic set at 19:30, amplified sets from 19:45',
                    'Three student bands and two food stalls',
                    'Waitlisted places are released 24 hours before the event',
                ],
            ],
        ];
    }
}
