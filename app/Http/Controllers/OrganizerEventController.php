<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizerEventController extends Controller
{
    /**
     * Paginated list with filters that survive pagination through withQueryString().
     */
    public function index(Request $request): View
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString(),
            'status' => $request->string('status')->toString(),
            'category' => $request->string('category')->toString(),
        ];

        $events = Event::query()
            ->withCount('registrations')
            ->search($filters['q'])
            ->category($filters['category'])
            ->when(
                in_array($filters['status'], Event::STATUSES, true),
                fn ($query) => $query->where('status', $filters['status'])
            )
            ->orderByDesc('starts_at')
            ->paginate(8)
            ->withQueryString();

        return view('organizer.events.index', [
            'events' => $events,
            'filters' => $filters,
            'statuses' => Event::STATUSES,
            'categories' => Event::CATEGORIES,
        ]);
    }

    public function create(): View
    {
        $event = new Event([
            'status' => 'draft',
            'category' => 'community',
            'capacity' => 50,
            'starts_at' => now()->addWeeks(2)->startOfHour(),
        ]);

        return view('organizer.events.create', ['event' => $event]);
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        $event = Event::query()->create($request->validated());

        return redirect()
            ->route('organizer.events.show', $event)
            ->with('status', "Event \"{$event->title}\" created.");
    }

    public function show(Event $event): View
    {
        $event->loadCount('registrations');
        $event->load([
            'registrations' => fn ($query) => $query->latest()->limit(10),
        ]);

        return view('organizer.events.show', ['event' => $event]);
    }

    public function edit(Event $event): View
    {
        $event->loadCount('registrations');

        return view('organizer.events.edit', ['event' => $event]);
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $event->update($request->validated());

        return redirect()
            ->route('organizer.events.show', $event)
            ->with('status', "Event \"{$event->title}\" updated.");
    }

    public function destroy(Event $event): RedirectResponse
    {
        $title = $event->title;

        $event->delete();

        return redirect()
            ->route('organizer.events.index')
            ->with('status', "Event \"{$title}\" and its registrations were deleted.");
    }
}
