@extends('layouts.app')

@section('title', 'Registration confirmed')

@section('content')
    <section class="section-space" aria-labelledby="confirmation-title">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card shadow-sm">
                        <div class="card-body p-4 p-lg-5">
                            <p class="mb-2"><span class="badge text-bg-success">Confirmed</span></p>
                            <h1 id="confirmation-title" class="display-6 fw-bold">Registration confirmed</h1>
                            <p class="lead">
                                Thanks, {{ $registration->name }}. Your place for {{ $registration->event->title }} is stored.
                            </p>

                            <div class="alert alert-success" role="status">
                                Registration reference <strong>REG-{{ str_pad((string) $registration->id, 5, '0', STR_PAD_LEFT) }}</strong>
                                was created at {{ $registration->created_at->format('H:i') }} on {{ $registration->created_at->format('j F Y') }}.
                            </div>

                            <dl class="row mb-0">
                                <dt class="col-sm-4">Name</dt>
                                <dd class="col-sm-8">{{ $registration->name }}</dd>

                                <dt class="col-sm-4">Email</dt>
                                <dd class="col-sm-8">{{ $registration->email }}</dd>

                                <dt class="col-sm-4">Event</dt>
                                <dd class="col-sm-8">
                                    {{ $registration->event->title }} -
                                    {{ $registration->event->starts_at->format('l j F Y, H:i') }}
                                </dd>

                                <dt class="col-sm-4">Venue</dt>
                                <dd class="col-sm-8">{{ $registration->event->venue }}</dd>

                                <dt class="col-sm-4">Attendance</dt>
                                <dd class="col-sm-8">
                                    {{ $registration->attendance_mode === 'online' ? 'Online stream' : 'In person on campus' }}
                                </dd>
                            </dl>

                            <h2 class="h4 mt-4">What happens next</h2>
                            <ol class="mb-0">
                                <li>Places are allocated in the order registrations are received.</li>
                                <li>We email you at the address above 48 hours before the event.</li>
                                <li>Reply to that email if your plans change so the place can be released.</li>
                            </ol>

                            <div class="d-flex flex-wrap gap-3 mt-4">
                                <a class="btn btn-brand" href="{{ route('events.index') }}">Back to all events</a>
                                <a class="btn btn-outline-secondary" href="{{ route('events.show', $registration->event) }}">
                                    View event details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
