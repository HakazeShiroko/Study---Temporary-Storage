<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    /**
     * Twelve published events in different capacity states, one draft and one cancelled.
     */
    public function run(): void
    {
        foreach ($this->events() as $event) {
            Event::updateOrCreate(['slug' => $event['slug']], $event);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function events(): array
    {
        return [
            [
                'title' => 'Sunrise Hackathon',
                'slug' => 'sunrise-hackathon',
                'description' => 'A twelve-hour build sprint for teams of two to four, with mentors from the School of Computing reviewing every project before the evening showcase. Hardware kits, power and lunch are provided; bring your own laptop and charger.',
                'category' => 'technology',
                'starts_at' => '2026-12-12 09:00:00',
                'venue' => 'Engineering Hub, Level 3',
                'capacity' => 120,
                'status' => 'published',
            ],
            [
                'title' => 'Autumn Careers Fair',
                'slug' => 'autumn-careers-fair',
                'description' => 'Twenty-four employers, portfolio reviews and a short interview clinic. Bring two printed copies of your CV if you want a same-day review. Employers cover software, data, infrastructure and product roles.',
                'category' => 'careers',
                'starts_at' => '2026-12-16 11:00:00',
                'venue' => 'Great Hall, North Campus',
                'capacity' => 200,
                'status' => 'published',
            ],
            [
                'title' => 'Courtyard Music Night',
                'slug' => 'courtyard-music-night',
                'description' => 'Three student bands, a low-volume acoustic set and food stalls. Doors open at 19:00 for the acoustic set; amplified sets start at 19:45 and finish by 22:00 to respect the courtyard noise limit.',
                'category' => 'culture',
                'starts_at' => '2026-12-18 19:30:00',
                'venue' => 'East Courtyard',
                'capacity' => 150,
                'status' => 'published',
            ],
            [
                'title' => 'Robotics Lab Open Day',
                'slug' => 'robotics-lab-open-day',
                'description' => 'Hands-on demonstrations from the robotics society, including the line-following and drone teams. Visitors can drive a test robot on the marked course under supervision.',
                'category' => 'technology',
                'starts_at' => '2027-01-09 10:00:00',
                'venue' => 'Robotics Lab, Building C',
                'capacity' => 60,
                'status' => 'published',
            ],
            [
                'title' => 'Research Poster Session',
                'slug' => 'research-poster-session',
                'description' => 'Final-year and postgraduate students present their projects as posters. Each presenter is available for questions for the full session, and the best three posters are announced at 16:00.',
                'category' => 'academic',
                'starts_at' => '2027-01-14 14:00:00',
                'venue' => 'Library Atrium',
                'capacity' => 80,
                'status' => 'published',
            ],
            [
                'title' => 'Startup Pitch Night',
                'slug' => 'startup-pitch-night',
                'description' => 'Six student teams pitch to a panel of alumni founders and investors. Each team has five minutes, followed by three minutes of questions and written feedback.',
                'category' => 'careers',
                'starts_at' => '2027-01-21 18:00:00',
                'venue' => 'Innovation Studio',
                'capacity' => 100,
                'status' => 'published',
            ],
            [
                'title' => 'Film Society Marathon',
                'slug' => 'film-society-marathon',
                'description' => 'Four films back to back with short introductions between them. The programme is voted for by members the week before; subtitles are on for every screening.',
                'category' => 'culture',
                'starts_at' => '2027-01-30 16:00:00',
                'venue' => 'Screening Room 2',
                'capacity' => 90,
                'status' => 'published',
            ],
            [
                'title' => 'Campus 5K Fun Run',
                'slug' => 'campus-5k-fun-run',
                'description' => 'A five-kilometre loop around the campus with a walking option. Registration includes a timing chip, a finisher medal and breakfast at the sports pavilion afterwards.',
                'category' => 'sport',
                'starts_at' => '2027-02-06 08:30:00',
                'venue' => 'Sports Track',
                'capacity' => 300,
                'status' => 'published',
            ],
            [
                'title' => 'Language Exchange Café',
                'slug' => 'language-exchange-cafe',
                'description' => 'Table groups by language, from beginner to conversational. Volunteers host each table and no preparation is required. Refreshments are included.',
                'category' => 'community',
                'starts_at' => '2027-02-11 17:00:00',
                'venue' => 'Global Lounge',
                'capacity' => 40,
                'status' => 'published',
            ],
            [
                'title' => 'Library Study Skills Workshop',
                'slug' => 'library-study-skills-workshop',
                'description' => 'A practical workshop on note making, reading strategies and using reference managers. Bring a laptop; the session includes a guided practice exercise.',
                'category' => 'academic',
                'starts_at' => '2027-02-18 13:00:00',
                'venue' => 'Library Training Room',
                'capacity' => 50,
                'status' => 'published',
            ],
            [
                'title' => 'Volunteer Fair',
                'slug' => 'volunteer-fair',
                'description' => 'Charities and student-led projects recruiting volunteers for the semester. Short talks run every half hour and there is a quiet room for conversations.',
                'category' => 'community',
                'starts_at' => '2027-02-25 11:00:00',
                'venue' => 'Union Hall',
                'capacity' => 120,
                'status' => 'published',
            ],
            [
                'title' => 'Winter Concert',
                'slug' => 'winter-concert',
                'description' => 'The university orchestra and choir perform a mixed programme with a short interval. Doors open 30 minutes before the performance; latecomers are admitted at the interval.',
                'category' => 'culture',
                'starts_at' => '2027-03-05 19:00:00',
                'venue' => 'Concert Hall',
                'capacity' => 400,
                'status' => 'published',
            ],
            [
                'title' => 'Spring Orientation',
                'slug' => 'spring-orientation',
                'description' => 'Orientation programme for students starting in the spring semester. The schedule is still being confirmed with the faculties and is not published yet.',
                'category' => 'community',
                'starts_at' => '2027-03-12 09:00:00',
                'venue' => 'Main Quad',
                'capacity' => 500,
                'status' => 'draft',
            ],
            [
                'title' => 'Outdoor Cinema Night',
                'slug' => 'outdoor-cinema-night',
                'description' => 'An outdoor screening on the west lawn, cancelled because the licence could not be renewed in time. Ticketholders were contacted directly.',
                'category' => 'culture',
                'starts_at' => '2027-01-08 20:00:00',
                'venue' => 'West Lawn',
                'capacity' => 200,
                'status' => 'cancelled',
            ],
        ];
    }
}
