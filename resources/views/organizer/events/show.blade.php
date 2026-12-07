@extends('layouts.app')

@section('title', $event->title)

@section('content')
    <section class="section-space" aria-labelledby="organizer-show-title">
        <div class="container">
            <nav aria-label="Breadcrumb" class="mb-3">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('organizer.events.index') }}">Organizer events</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $event->title }}</li>
                </ol>
            </nav>

            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h1 id="organizer-show-title" class="h2 mb-0">{{ $event->title }}</h1>
                        @include('events.partials.status-badge', ['availability' => $event->availability])
                    </div>
                    <p class="text-body-secondary mb-0">
                        {{ ucfirst($event->category) }} &middot; {{ $event->starts_at->format('l j F Y, H:i') }} &middot; {{ $event->venue }}
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-brand" href="{{ route('organizer.events.edit', $event) }}">Edit event</a>
                    <button class="btn btn-outline-danger" type="button" data-bs-toggle="modal"
                            data-bs-target="#delete-event">Delete</button>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card shadow-sm h-100">
                        <div class="card-body p-4">
                            <h2 class="h4">Details</h2>
                            <p class="text-body-secondary">{{ $event->description }}</p>
                            <dl class="row mb-0">
                                <dt class="col-sm-4">Status</dt>
                                <dd class="col-sm-8">{{ ucfirst($event->status) }}</dd>

                                <dt class="col-sm-4">Capacity</dt>
                                <dd class="col-sm-8">{{ $event->capacity }} places</dd>

                                <dt class="col-sm-4">Taken</dt>
                                <dd class="col-sm-8">{{ $event->registrations_count }} registrations, {{ $event->places_left }} left</dd>

                                <dt class="col-sm-4">Slug</dt>
                                <dd class="col-sm-8"><code>{{ $event->slug }}</code></dd>

                                <dt class="col-sm-4">Created</dt>
                                <dd class="col-sm-8">{{ $event->created_at->format('j F Y, H:i') }}</dd>

                                <dt class="col-sm-4">Updated</dt>
                                <dd class="col-sm-8">{{ $event->updated_at->format('j F Y, H:i') }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card shadow-sm h-100">
                        <div class="card-body p-4">
                            <h2 class="h4">Public view</h2>
                            <p class="text-body-secondary small">
                                The public page shows the availability badge derived from the places taken.
                            </p>
                            <a class="btn btn-outline-secondary"
                               href="{{ route('events.show', $event) }}">Open public page</a>
                        </div>
                    </div>
                </div>
            </div>

            <h2 class="h4 mt-5">Latest registrations</h2>
            @if ($event->registrations->isEmpty())
                <div class="alert alert-info" role="status">No registrations yet.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle">
                        <caption class="small text-body-secondary">The 10 most recent registrations for this event.</caption>
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Email</th>
                                <th scope="col">Attendance</th>
                                <th scope="col">Registered</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($event->registrations as $registration)
                                <tr>
                                    <td>{{ $registration->name }}</td>
                                    <td>{{ $registration->email }}</td>
                                    <td>{{ $registration->attendance_mode === 'online' ? 'Online' : 'In person' }}</td>
                                    <td>{{ $registration->created_at->format('j M Y, H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="modal fade" id="delete-event" tabindex="-1" aria-labelledby="delete-event-label" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="delete-event-label">Delete "{{ $event->title }}"?</h2>
                            <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-0">
                                This deletes the event and its {{ $event->registrations_count }} registrations.
                                The action cannot be undone.
                            </p>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                            <form method="POST" action="{{ route('organizer.events.destroy', $event) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger" type="submit">Delete event</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
