@extends('layouts.app')

@section('title', $event['title'])
@section('description', $event['summary'])

@section('content')
    <section class="section-space" aria-labelledby="event-title">
        <div class="container">
            <nav aria-label="Breadcrumb" class="mb-3">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('events.index') }}">All events</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $event['title'] }}</li>
                </ol>
            </nav>

            <div class="row g-4 g-lg-5">
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <h1 id="event-title" class="display-6 fw-bold mb-0">{{ $event['title'] }}</h1>
                        @include('events.partials.status-badge', ['status' => $event['status']])
                    </div>
                    <p class="lead">{{ $event['summary'] }}</p>
                    <p class="text-body-secondary">{{ $event['description'] }}</p>

                    <dl class="row mt-4 mb-0">
                        <dt class="col-sm-4">When</dt>
                        <dd class="col-sm-8">{{ $event['display_date'] }}</dd>

                        <dt class="col-sm-4">Where</dt>
                        <dd class="col-sm-8">{{ $event['venue'] }}</dd>

                        <dt class="col-sm-4">Places left</dt>
                        <dd class="col-sm-8">
                            @if ($event['places_left'] > 0)
                                {{ $event['places_left'] }} of {{ $event['capacity'] }}
                            @else
                                Waitlist only
                            @endif
                        </dd>

                        <dt class="col-sm-4">Format</dt>
                        <dd class="col-sm-8">{{ $event['format'] }}</dd>

                        <dt class="col-sm-4">Access</dt>
                        <dd class="col-sm-8">{{ $event['access'] }}</dd>
                    </dl>

                    <h2 class="h4 mt-4">What to expect</h2>
                    <ul class="mb-0">
                        @foreach ($event['topics'] as $topic)
                            <li>{{ $topic }}</li>
                        @endforeach
                    </ul>
                </div>

                <div class="col-lg-5">
                    <img src="{{ asset($event['image']) }}" class="img-fluid w-100 rounded-4 mb-4"
                         width="800" height="450" alt="{{ $event['image_alt'] }}">

                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <h2 class="h3 mb-1">Register for this event</h2>
                            <p class="text-body-secondary small">
                                The form is pre-filled with {{ $event['title'] }}; you can still change the choice.
                            </p>

                            @include('events.partials.registration-form')
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
