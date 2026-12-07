@extends('layouts.app')

@section('title', 'New event')

@section('content')
    <section class="section-space" aria-labelledby="create-title">
        <div class="container">
            <nav aria-label="Breadcrumb" class="mb-3">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('organizer.events.index') }}">Organizer events</a></li>
                    <li class="breadcrumb-item active" aria-current="page">New event</li>
                </ol>
            </nav>

            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <h1 id="create-title" class="h2 mb-4">Create an event</h1>
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            @include('organizer.events._form', ['event' => $event])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
