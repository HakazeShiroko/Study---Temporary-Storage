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
                                Thanks, {{ $registration['name'] }}. Your interest in {{ $event['title'] }} is recorded for this request.
                            </p>

                            <div class="alert alert-success" role="status">
                                A confirmation would be sent to {{ $registration['email'] }} once email delivery is added.
                            </div>

                            <dl class="row mb-0">
                                <dt class="col-sm-4">Name</dt>
                                <dd class="col-sm-8">{{ $registration['name'] }}</dd>

                                <dt class="col-sm-4">Email</dt>
                                <dd class="col-sm-8">{{ $registration['email'] }}</dd>

                                <dt class="col-sm-4">Event</dt>
                                <dd class="col-sm-8">{{ $event['title'] }} - {{ $event['display_date'] }}</dd>

                                <dt class="col-sm-4">Venue</dt>
                                <dd class="col-sm-8">{{ $event['venue'] }}</dd>

                                <dt class="col-sm-4">Attendance</dt>
                                <dd class="col-sm-8">
                                    {{ $registration['attendance_mode'] === 'online' ? 'Online stream' : 'In person on campus' }}
                                </dd>
                            </dl>

                            <h2 class="h4 mt-4">What happens next</h2>
                            <ol class="mb-0">
                                <li>Places are allocated in the order registrations are received.</li>
                                <li>We email you at the address above 48 hours before the event.</li>
                                <li>Reply to that email if your plans change so the place can be released.</li>
                            </ol>

                            <p class="small text-body-secondary mt-4 mb-0">
                                Lab 3 keeps this registration in the response only. Storing it in MySQL arrives in Lab 4.
                            </p>

                            <div class="d-flex flex-wrap gap-3 mt-4">
                                <a class="btn btn-brand" href="{{ route('events.index') }}">Back to all events</a>
                                <a class="btn btn-outline-secondary" href="{{ route('events.show', $event['id']) }}">View event details</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
