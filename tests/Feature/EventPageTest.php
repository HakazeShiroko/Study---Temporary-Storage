<?php

namespace Tests\Feature;

use Tests\TestCase;

class EventPageTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validRegistration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aisha Rahman',
            'email' => 'aisha.rahman@campus.edu',
            'event_id' => 2,
            'attendance_mode' => 'in_person',
            'terms' => '1',
        ], $overrides);
    }

    public function test_events_index_returns_200_and_lists_every_event(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Campus Events Portal')
            ->assertSee('Sunrise Hackathon')
            ->assertSee('Autumn Careers Fair')
            ->assertSee('Courtyard Music Night');
    }

    public function test_known_event_detail_returns_200(): void
    {
        $this->get('/events/1')
            ->assertOk()
            ->assertSee('Sunrise Hackathon')
            ->assertSee('Engineering Hub, Level 3');
    }

    public function test_unknown_event_detail_returns_the_friendly_404_page(): void
    {
        $this->get('/events/999')
            ->assertNotFound()
            ->assertSee('We could not find that event')
            ->assertSee('Browse all events');
    }

    public function test_event_route_rejects_a_non_numeric_identifier(): void
    {
        $this->get('/events/sunrise-hackathon')->assertNotFound();
    }

    public function test_named_routes_resolve_to_the_expected_urls(): void
    {
        $this->assertSame(url('/'), route('events.index'));
        $this->assertSame(url('/events/3'), route('events.show', 3));
        $this->assertSame(url('/registrations'), route('registrations.store'));
    }

    public function test_registration_form_posts_to_the_named_route_with_a_csrf_token(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('action="'.route('registrations.store').'"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_invalid_registration_redirects_back_with_field_errors(): void
    {
        $this->from('/')
            ->post('/registrations', [])
            ->assertRedirect('/')
            ->assertSessionHasErrors(['name', 'email', 'event_id', 'attendance_mode', 'terms'])
            ->assertSessionHasInput('name', '');
    }

    public function test_invalid_registration_never_reaches_the_confirmation_page(): void
    {
        $response = $this->post('/registrations', $this->validRegistration(['email' => 'not-an-email']));

        $response->assertStatus(302);
        $response->assertDontSee('Registration confirmed');
        $response->assertSessionHasErrors('email');
    }

    public function test_invalid_submission_preserves_old_input_and_shows_messages(): void
    {
        $response = $this->from('/')
            ->followingRedirects()
            ->post('/registrations', $this->validRegistration(['email' => 'not-an-email']));

        $response->assertOk()
            ->assertSee('value="Aisha Rahman"', false)
            ->assertSee('Enter a valid email address');
    }

    public function test_registration_rejects_an_event_outside_the_catalogue(): void
    {
        $this->post('/registrations', $this->validRegistration(['event_id' => 99]))
            ->assertSessionHasErrors('event_id');
    }

    public function test_terms_must_be_accepted(): void
    {
        $this->post('/registrations', $this->validRegistration(['terms' => '0']))
            ->assertSessionHasErrors('terms');
    }

    public function test_valid_registration_shows_the_confirmation_page(): void
    {
        $this->post('/registrations', $this->validRegistration())
            ->assertOk()
            ->assertSee('Registration confirmed')
            ->assertSee('Aisha Rahman')
            ->assertSee('Autumn Careers Fair')
            ->assertSee('In person on campus');
    }

    public function test_confirmation_escapes_user_supplied_values(): void
    {
        $payload = '<script>alert("xss")</script>';

        $response = $this->post('/registrations', $this->validRegistration(['name' => $payload]));

        $response->assertOk();
        $response->assertDontSee($payload, false);
        $response->assertSee(e($payload), false);
    }

    public function test_registration_endpoint_rejects_get_requests(): void
    {
        $this->get('/registrations')->assertStatus(405);
    }
}
