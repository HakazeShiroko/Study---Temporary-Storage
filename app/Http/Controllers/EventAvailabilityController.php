<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\JsonResponse;

class EventAvailabilityController extends Controller
{
    /**
     * JSON availability for one published event, used by resources/js/modules/availability.js.
     */
    public function show(Event $event): JsonResponse
    {
        abort_unless($event->status === 'published', 404);

        $event->loadCount('registrations');

        return response()
            ->json([
                'event_id' => $event->getKey(),
                'title' => $event->title,
                'capacity' => $event->capacity,
                'taken' => $event->places_taken,
                'remaining' => $event->places_left,
                'availability' => $event->availability,
                'starts_at' => $event->starts_at->toIso8601String(),
            ])
            ->header('Cache-Control', 'no-store');
    }
}
