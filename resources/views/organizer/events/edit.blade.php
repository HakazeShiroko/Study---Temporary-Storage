@extends('layouts.app')

@section('title', 'Edit '.$event->title)

@section('content')
    <section class="section-space" aria-labelledby="edit-title">
        <div class="container">
            <nav aria-label="Breadcrumb" class="mb-3">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('organizer.events.index') }}">Organizer events</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('organizer.events.show', $event) }}">{{ $event->title }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit</li>
                </ol>
            </nav>

            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <h1 id="edit-title" class="h2 mb-4">Edit {{ $event->title }}</h1>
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
