<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Public list. Filters come from the query string so they work without JavaScript.
     */
    public function index(Request $request): View
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString(),
            'category' => $request->string('category')->toString(),
            'availability' => $request->string('availability')->toString(),
        ];

        $events = Event::query()
            ->published()
            ->upcoming()
            ->withCount('registrations')
            ->search($filters['q'])
            ->category($filters['category'])
            ->availability($filters['availability'])
            ->orderBy('starts_at')
            ->get();

        return view('events.index', [
            'events' => $events,
            'categories' => Event::CATEGORIES,
            'filters' => $filters,
            'totalPublished' => Event::query()->published()->upcoming()->count(),
        ]);
    }

    /**
     * Public detail page. Draft and cancelled events are not visible to visitors.
     */
    public function show(Event $event): View
    {
        abort_unless($event->status === 'published', 404);

        $event->loadCount('registrations');

        return view('events.show', [
            'event' => $event,
            'events' => Event::query()
                ->published()
                ->upcoming()
                ->withCount('registrations')
                ->orderBy('starts_at')
                ->get(),
            'selectedEventId' => $event->getKey(),
        ]);
    }
}
