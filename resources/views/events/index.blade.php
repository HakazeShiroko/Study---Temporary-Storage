@extends('layouts.app')

@section('title', 'Upcoming events')
@section('description', 'Campus Events Portal: browse this semester\'s events, check the schedule and register your interest.')

@section('content')
    <section class="section-space" aria-labelledby="page-title">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-9">
                    <p class="text-uppercase small fw-semibold text-body-secondary mb-2">Semester 2 &middot; 2026</p>
                    <h1 id="page-title" class="display-5 fw-bold">Campus Events Portal</h1>
                    <p class="lead mb-4">
                        One place to find this semester's student events, check the schedule and register your
                        interest. Events are loaded on the server and rendered with Blade.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a class="btn btn-brand btn-lg" href="#register">Register your interest</a>
                        <a class="btn btn-outline-secondary btn-lg" href="#events">Browse events</a>
                    </div>
                </div>
            </div>
            <div class="row mt-5">
                <div class="col-12">
                    <img src="{{ asset('images/campus-events-hero.png') }}" class="img-fluid w-100 rounded-4"
                         width="1600" height="760"
                         alt="Illustration of the campus skyline at dusk with the library windows lit.">
                </div>
            </div>
        </div>
    </section>

    <section id="events" class="section-space" aria-labelledby="events-title">
        <div class="container">
            <div class="row align-items-end mb-4">
                <div class="col-lg-8">
                    <h2 id="events-title" class="h1">Events this week</h2>
                    <p class="text-body-secondary mb-0">
                        {{ count($events) }} events are open for interest. Places are released in order of registration.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                    <p class="small text-body-secondary mb-0">Updated 6 October 2026</p>
                </div>
            </div>

            <div class="row g-4">
                @foreach ($events as $event)
                    <article class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm">
                            <img src="{{ asset($event['image']) }}" class="card-img-top h-auto" width="800" height="450"
                                 alt="{{ $event['image_alt'] }}">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <h3 class="h5 card-title mb-0">{{ $event['title'] }}</h3>
                                    @include('events.partials.status-badge', ['status' => $event['status']])
                                </div>
                                <p class="card-text text-body-secondary">{{ $event['summary'] }}</p>
                                <ul class="list-unstyled small text-body-secondary mb-3">
                                    <li><strong>When:</strong> {{ $event['display_date'] }}</li>
                                    <li><strong>Where:</strong> {{ $event['venue'] }}</li>
                                    <li>
                                        <strong>Places:</strong>
                                        @if ($event['places_left'] > 0)
                                            {{ $event['places_left'] }} of {{ $event['capacity'] }} remaining
                                        @else
                                            Waitlist only
                                        @endif
                                    </li>
                                </ul>
                                <a class="btn btn-brand mt-auto stretched-link" href="{{ route('events.show', $event['id']) }}">
                                    Details and registration
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="schedule" class="section-space" aria-labelledby="schedule-title">
        <div class="container">
            <h2 id="schedule-title" class="h1 mb-3">Schedule</h2>
            <p class="text-body-secondary">On the day, sessions run to this timetable. Scroll the table sideways on a narrow screen; the rest of the page never scrolls horizontally.</p>
            <div class="table-responsive" role="region" aria-labelledby="schedule-title" tabindex="0">
                <table class="table table-striped table-hover align-middle">
                    <caption class="small text-body-secondary">Campus Events Portal timetable, semester 2, 2026.</caption>
                    <thead>
                        <tr>
                            <th scope="col">Time</th>
                            <th scope="col">Session</th>
                            <th scope="col">Venue</th>
                            <th scope="col">Access</th>
                            <th scope="col">Places left</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($schedule as $slot)
                            <tr>
                                <th scope="row">{{ $slot['time'] }}</th>
                                <td>{{ $slot['session'] }}</td>
                                <td>{{ $slot['venue'] }}</td>
                                <td>{{ $slot['access'] }}</td>
                                <td>{{ $slot['places'] }}</td>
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
