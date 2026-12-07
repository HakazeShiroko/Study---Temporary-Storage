@extends('layouts.app')

@section('title', 'Upcoming events')
@section('description', 'Campus Events Portal: browse this semester\'s events, filter them and register your interest.')

@section('content')
    <section class="section-space pb-0" aria-labelledby="page-title">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-9">
                    <p class="text-uppercase small fw-semibold text-body-secondary mb-2">Semester 2 &middot; 2026</p>
                    <h1 id="page-title" class="display-5 fw-bold">Campus Events Portal</h1>
                    <p class="lead mb-4">
                        Every event on this page comes from the database. Filter by text, category or
                        availability, then open an event to register.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a class="btn btn-brand btn-lg" href="#register">Register your interest</a>
                        <a class="btn btn-outline-secondary btn-lg" href="#events">Browse events</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="events" class="section-space" aria-labelledby="events-title">
        <div class="container">
            <div class="row align-items-end mb-4">
                <div class="col-lg-8">
                    <h2 id="events-title" class="h1">Events this semester</h2>
                    <p class="text-body-secondary mb-0">Places are released in order of registration; opening an event shows the live count.</p>
                </div>
                <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                    <p class="small text-body-secondary mb-0">{{ $totalPublished }} published events</p>
                </div>
            </div>

            <form id="event-filters" class="row g-3 align-items-end mb-4" method="get"
                  action="{{ route('events.index') }}" role="search" aria-label="Filter events"
                  data-filter-form>
                <div class="col-12 col-md-5">
                    <label class="form-label" for="q">Search</label>
                    <input class="form-control" id="q" name="q" type="search" value="{{ $filters['q'] }}"
                           placeholder="Title or venue" autocomplete="off">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="category">Category</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected($filters['category'] === $category)>
                                {{ ucfirst($category) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="availability">Availability</label>
                    <select class="form-select" id="availability" name="availability">
                        <option value="">Any</option>
                        <option value="available" @selected($filters['availability'] === 'available')>Places left</option>
                        <option value="full" @selected($filters['availability'] === 'full')>Full</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button class="btn btn-brand flex-grow-1" type="submit">Filter</button>
                    <a class="btn btn-outline-secondary" href="{{ route('events.index') }}" data-filter-reset>Reset</a>
                </div>
            </form>

            <p id="result-count" class="small text-body-secondary" data-result-count data-total="{{ $totalPublished }}">
                Showing {{ $events->count() }} of {{ $totalPublished }} events.
            </p>
            <p id="filter-status" class="visually-hidden" role="status" aria-live="polite" data-filter-status></p>

            <div class="row g-4" id="event-list" data-event-list>
                @forelse ($events as $event)
                    <article class="col-12 col-md-6 col-lg-4" data-event-card
                             data-title="{{ Str::lower($event->title) }}"
                             data-venue="{{ Str::lower($event->venue) }}"
                             data-category="{{ $event->category }}"
                             data-availability="{{ $event->availability }}">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <h3 class="h5 card-title mb-0">
                                        <a class="link-body-emphasis text-decoration-none stretched-link"
                                           href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
                                    </h3>
                                    @include('events.partials.status-badge', ['availability' => $event->availability])
                                </div>
                                <p class="small text-body-secondary text-uppercase mb-2">{{ $event->category }}</p>
                                <p class="card-text text-body-secondary">{{ Str::limit($event->description, 130) }}</p>
                                <ul class="list-unstyled small text-body-secondary mb-3">
                                    <li><strong>When:</strong> {{ $event->starts_at->format('D j M, H:i') }}</li>
                                    <li><strong>Where:</strong> {{ $event->venue }}</li>
                                    <li>
                                        <strong>Places:</strong>
                                        @if ($event->places_left > 0)
                                            {{ $event->places_left }} of {{ $event->capacity }} left
                                        @else
                                            Full
                                        @endif
                                    </li>
                                </ul>
                                <span class="btn btn-brand mt-auto" aria-hidden="true">View details</span>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-12" data-empty-state>
                        <div class="alert alert-info mb-0" role="status">
                            No events match those filters.
                            <a href="{{ route('events.index') }}">Reset the filters</a> to see every event.
                        </div>
                    </div>
                @endforelse
            </div>

            <p class="alert alert-info mt-4 d-none" id="filter-empty" data-filter-empty role="status">
                No events match those filters on this page.
            </p>
        </div>
    </section>

    <section id="timetable" class="section-space" aria-labelledby="timetable-title">
        <div class="container">
            <h2 id="timetable-title" class="h1 mb-3">Timetable</h2>
            <p class="text-body-secondary">Built from the same records as the cards. Scroll the table sideways on a narrow screen; the rest of the page never scrolls horizontally.</p>
            <div class="table-responsive" role="region" aria-labelledby="timetable-title" tabindex="0">
                <table class="table table-striped table-hover align-middle">
                    <caption class="small text-body-secondary">Published events this semester.</caption>
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Event</th>
                            <th scope="col">Venue</th>
                            <th scope="col">Category</th>
                            <th scope="col">Places left</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($events as $event)
                            <tr>
                                <th scope="row">{{ $event->starts_at->format('D j M H:i') }}</th>
                                <td><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></td>
                                <td>{{ $event->venue }}</td>
                                <td>{{ ucfirst($event->category) }}</td>
                                <td>{{ $event->places_left }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section id="register" class="section-space" aria-labelledby="register-title">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <h2 id="register-title" class="h1 mb-1">Register your interest</h2>
                            <p class="text-body-secondary">We only use these details to allocate places and to contact you about the event you selected.</p>

                            @include('events.partials.registration-form')
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <aside class="card h-100" aria-labelledby="bring-title">
                        <div class="card-body p-4">
                            <h2 id="bring-title" class="h5">What to bring</h2>
                            <ul class="mb-0">
                                <li>Student card for entry checks.</li>
                                <li>A laptop and charger for the hackathon.</li>
                                <li>Two printed copies of your CV for the careers fair.</li>
                                <li>Reusable water bottle; the courtyard has refill points.</li>
                            </ul>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </section>
@endsection
