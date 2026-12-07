<?php

namespace App\Services;

use App\Exceptions\RegistrationRejected;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    /**
     * Create a registration inside one transaction, so capacity, duplicate and status
     * checks cannot drift apart from the insert.
     *
     * @param  array{name: string, email: string, attendance_mode: string}  $data
     *
     * @throws RegistrationRejected
     */
    public function register(Event $event, array $data): Registration
    {
        try {
            return DB::transaction(function () use ($event, $data): Registration {
                // Lock the row so two concurrent requests serialise on this event.
                $locked = Event::query()
                    ->whereKey($event->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== 'published') {
                    throw new RegistrationRejected('event_id', 'This event is not accepting registrations.');
                }

                if ($locked->registrations()->where('email', $data['email'])->exists()) {
                    throw new RegistrationRejected('email', 'That email address is already registered for this event.');
                }

                if ($locked->registrations()->count() >= $locked->capacity) {
                    throw new RegistrationRejected('event_id', 'This event is full. Email the organiser to join the waitlist.');
                }

                return $locked->registrations()->create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'attendance_mode' => $data['attendance_mode'],
                ]);
            });
        } catch (QueryException $exception) {
            // The unique index on (event_id, email) is the last line of defence when two
            // requests race past the pre-check above.
            if ($this->isDuplicateKey($exception)) {
                throw new RegistrationRejected('email', 'That email address is already registered for this event.');
            }

            throw $exception;
        }
    }

    private function isDuplicateKey(QueryException $exception): bool
    {
        // 1062 = ER_DUP_ENTRY (MySQL), 19 = SQLITE_CONSTRAINT (SQLite, used by the tests).
        return in_array((string) $exception->getCode(), ['23000', '1062', '19'], true)
            || str_contains($exception->getMessage(), 'Duplicate entry')
            || str_contains($exception->getMessage(), 'UNIQUE constraint failed');
    }
}
