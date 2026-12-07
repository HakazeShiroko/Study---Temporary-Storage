@extends('layouts.app')

@section('title', $event->title)
@section('description', Str::limit($event->description, 150))

@section('content')
    <section class="section-space" aria-labelledby="event-title">
        <div class="container">
            <nav aria-label="Breadcrumb" class="mb-3">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('events.index') }}">All events</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $event->title }}</li>
                </ol>
            </nav>

            <div class="row g-4 g-lg-5">
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <h1 id="event-title" class="display-6 fw-bold mb-0">{{ $event->title }}</h1>
                        @include('events.partials.status-badge', ['availability' => $event->availability])
                    </div>
                    <p class="small text-body-secondary text-uppercase">{{ $event->category }}</p>
                    <p class="lead">{{ Str::limit($event->description, 180) }}</p>
                    <p class="text-body-secondary">{{ $event->description }}</p>

                    <dl class="row mt-4 mb-0">
                        <dt class="col-sm-4">When</dt>
                        <dd class="col-sm-8">{{ $event->starts_at->format('l j F Y, H:i') }}</dd>

                        <dt class="col-sm-4">Where</dt>
                        <dd class="col-sm-8">{{ $event->venue }}</dd>

                        <dt class="col-sm-4">Places left</dt>
                        <dd class="col-sm-8" data-places-left>
                            @if ($event->places_left > 0)
                                {{ $event->places_left }} of {{ $event->capacity }}
                            @else
                                Full - waitlist by email
                            @endif
                        </dd>

                        <dt class="col-sm-4">Registrations</dt>
                        <dd class="col-sm-8">{{ $event->registrations_count }} recorded</dd>

                        <dt class="col-sm-4">Reference</dt>
                        <dd class="col-sm-8"><code>EV-{{ str_pad((string) $event->id, 4, '0', STR_PAD_LEFT) }}</code></dd>
                    </dl>

                    <p class="small text-body-secondary mt-4 mb-0">
                        Event data is stored in MySQL and rendered by Blade; the registration form on this
                        page writes to the <code>registrations</code> table.
                    </p>
                </div>

                <div class="col-lg-5">
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <h2 class="h3 mb-1">Register for this event</h2>
                            <p class="text-body-secondary small">
                                The form is pre-filled with {{ $event->title }}; you can still change the choice.
                            </p>

                            @include('events.partials.registration-form', [
                                'events' => $events,
                                'selectedEventId' => $selectedEventId,
                            ])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
