@extends('layouts.app')

@section('title', 'Organizer events')

@section('content')
    <section class="section-space" aria-labelledby="organizer-title">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h1 id="organizer-title" class="h2 mb-1">Organizer: events</h1>
                    <p class="text-body-secondary mb-0">
                        {{ $events->total() }} events, {{ $events->perPage() }} per page.
                    </p>
                </div>
                <a class="btn btn-brand" href="{{ route('organizer.events.create') }}">New event</a>
            </div>

            <form method="get" action="{{ route('organizer.events.index') }}" class="row g-3 align-items-end mb-4"
                  role="search" aria-label="Filter organizer events">
                <div class="col-12 col-md-5">
                    <label class="form-label" for="q">Search</label>
                    <input class="form-control" id="q" name="q" type="search" value="{{ $filters['q'] }}"
                           placeholder="Title or venue" autocomplete="off">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Any status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="category">Category</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">Any</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ ucfirst($category) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button class="btn btn-brand flex-grow-1" type="submit">Filter</button>
                    <a class="btn btn-outline-secondary" href="{{ route('organizer.events.index') }}">Reset</a>
                </div>
            </form>

            @if ($events->isEmpty())
                <div class="alert alert-info" role="status">
                    No events match those filters.
                    <a href="{{ route('organizer.events.index') }}">Reset the filters</a>.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <caption class="small text-body-secondary">Organizer event list, newest first.</caption>
                        <thead>
                            <tr>
                                <th scope="col">Event</th>
                                <th scope="col">Starts</th>
                                <th scope="col">Places</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($events as $event)
                                <tr>
                                    <th scope="row">
                                        <a href="{{ route('organizer.events.show', $event) }}">{{ $event->title }}</a>
                                        <div class="small text-body-secondary">{{ ucfirst($event->category) }}</div>
                                    </th>
                                    <td>{{ $event->starts_at->format('j M Y, H:i') }}</td>
                                    <td>{{ $event->registrations_count }} / {{ $event->capacity }}</td>
                                    <td>
                                        @include('events.partials.status-badge', ['availability' => $event->availability])
                                        <div class="small text-body-secondary">{{ $event->status }}</div>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm" role="group" aria-label="Actions for {{ $event->title }}">
                                            <a class="btn btn-outline-secondary" href="{{ route('organizer.events.edit', $event) }}">Edit</a>
                                            <button class="btn btn-outline-danger" type="button"
                                                    data-bs-toggle="modal" data-bs-target="#delete-event-{{ $event->id }}">
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $events->links() }}
            @endif

            @foreach ($events as $event)
                <div class="modal fade" id="delete-event-{{ $event->id }}" tabindex="-1"
                     aria-labelledby="delete-label-{{ $event->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2 class="modal-title fs-5" id="delete-label-{{ $event->id }}">
                                    Delete "{{ $event->title }}"?
                                </h2>
                                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <p class="mb-0">
                                    This also deletes the {{ $event->registrations_count }} registrations attached to it.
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
            @endforeach
        </div>
    </section>
@endsection
