@extends('layouts.app')

@section('title', 'Event not found')

@section('content')
    <section class="section-space" aria-labelledby="not-found-title">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <p class="text-uppercase small fw-semibold text-body-secondary mb-2">Error 404</p>
                    <h1 id="not-found-title" class="display-6 fw-bold">We could not find that event</h1>
                    <p class="lead mb-4">
                        The event you asked for does not exist, or the link is out of date. Every event that is
                        still open is listed on the events page.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a class="btn btn-brand btn-lg" href="{{ route('events.index') }}#register">Register for an event</a>
                        <a class="btn btn-outline-secondary btn-lg" href="{{ route('events.index') }}">Browse all events</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
