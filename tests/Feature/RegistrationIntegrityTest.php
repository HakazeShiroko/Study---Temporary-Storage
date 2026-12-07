<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class RegistrationIntegrityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Event $event, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aisha Rahman',
            'email' => 'aisha.rahman@campus.edu',
            'event_id' => $event->id,
            'attendance_mode' => 'in_person',
            'terms' => '1',
        ], $overrides);
    }

    public function test_a_valid_registration_is_stored_and_redirects_to_the_confirmation(): void
    {
        $event = Event::factory()->create(['capacity' => 10]);

        $this->post(route('registrations.store'), $this->payload($event))
            ->assertRedirect(route('registrations.confirmation'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'email' => 'aisha.rahman@campus.edu',
        ]);

        $this->get(route('registrations.confirmation'))
            ->assertOk()
            ->assertSee('Registration confirmed')
            ->assertSee('aisha.rahman@campus.edu');
    }

    public function test_the_confirmation_page_is_not_reachable_without_a_session_registration(): void
    {
        $this->get(route('registrations.confirmation'))->assertNotFound();
    }

    public function test_a_duplicate_registration_for_the_same_event_is_rejected(): void
    {
        $event = Event::factory()->create(['capacity' => 10]);
        Registration::factory()->for($event)->create(['email' => 'aisha.rahman@campus.edu']);

        $this->post(route('registrations.store'), $this->payload($event))
            ->assertSessionHasErrors('email');

        $this->assertSame(1, Registration::query()->count());
    }

    public function test_the_same_email_can_register_for_a_different_event(): void
    {
        $first = Event::factory()->create(['capacity' => 10]);
        $second = Event::factory()->create(['capacity' => 10]);

        Registration::factory()->for($first)->create(['email' => 'aisha.rahman@campus.edu']);

        $this->post(route('registrations.store'), $this->payload($second))
            ->assertRedirect(route('registrations.confirmation'));

        $this->assertSame(2, Registration::query()->count());
    }

    public function test_a_full_event_is_rejected_even_when_the_form_is_posted_directly(): void
    {
        $event = Event::factory()->create(['capacity' => 2]);
        Registration::factory()->count(2)->for($event)->create();

        $this->post(route('registrations.store'), $this->payload($event))
            ->assertSessionHasErrors('event_id');

        $this->assertSame(2, Registration::query()->count());
    }

    public function test_a_cancelled_event_is_rejected(): void
    {
        $event = Event::factory()->cancelled()->create(['capacity' => 10]);

        $this->post(route('registrations.store'), $this->payload($event))
            ->assertSessionHasErrors('event_id');

        $this->assertSame(0, Registration::query()->count());
    }

    public function test_the_registration_transaction_rolls_back_when_a_later_step_fails(): void
    {
        $event = Event::factory()->create(['capacity' => 10]);

        Registration::created(function (): void {
            throw new RuntimeException('Forced failure after the insert');
        });

        try {
            app(RegistrationService::class)->register($event, [
                'name' => 'Aisha Rahman',
                'email' => 'aisha.rahman@campus.edu',
                'attendance_mode' => 'in_person',
            ]);
            $this->fail('The forced exception should have propagated');
        } catch (RuntimeException $exception) {
            $this->assertSame('Forced failure after the insert', $exception->getMessage());
        }

        // The insert inside the transaction was rolled back.
        $this->assertSame(0, Registration::query()->count());
    }

    public function test_the_database_unique_index_blocks_a_duplicate_that_bypasses_the_service(): void
    {
        $event = Event::factory()->create(['capacity' => 10]);
        Registration::factory()->for($event)->create(['email' => 'aisha.rahman@campus.edu']);

        $this->expectException(QueryException::class);

        Registration::query()->create([
            'event_id' => $event->id,
            'name' => 'Someone Else',
            'email' => 'aisha.rahman@campus.edu',
            'attendance_mode' => 'online',
        ]);
    }

    public function test_the_foreign_key_blocks_a_registration_for_a_missing_event(): void
    {
        $this->expectException(QueryException::class);

        Registration::query()->create([
            'event_id' => 999999,
            'name' => 'Orphaned Registration',
            'email' => 'orphan@campus.edu',
            'attendance_mode' => 'online',
        ]);
    }

    public function test_a_json_request_gets_a_422_with_the_field_errors(): void
    {
        $event = Event::factory()->create(['capacity' => 10]);

        $this->postJson(route('registrations.store'), ['event_id' => $event->id, 'email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'attendance_mode', 'terms']);
    }
}
