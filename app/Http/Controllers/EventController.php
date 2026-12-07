<?php

namespace App\Http\Controllers;

use App\Support\EventCatalog;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Show every event in the fictional catalogue.
     */
    public function index(): View
    {
        return view('events.index', [
            'events' => EventCatalog::all(),
            'schedule' => EventCatalog::schedule(),
            'selectedEventId' => null,
        ]);
    }

    /**
     * Show one event, or a friendly 404 when the identifier is not in the catalogue.
     */
    public function show(int $event): View
    {
        $record = EventCatalog::find($event);

        abort_if($record === null, 404);

        return view('events.show', [
            'event' => $record,
            'events' => EventCatalog::all(),
            'selectedEventId' => $record['id'],
        ]);
    }
}
