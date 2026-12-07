@php
    $isEdit = $event->exists;
    $fieldValue = fn (string $field, $fallback = null) => old($field, $event->{$field} ?? $fallback);
    $invalid = fn (string $field): string => $errors->has($field) ? ' is-invalid' : '';
@endphp

<form method="POST"
      action="{{ $isEdit ? route('organizer.events.update', $event) : route('organizer.events.store') }}"
      class="row g-3">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="col-12">
            <div class="alert alert-danger" id="validation-summary" role="alert" tabindex="-1">
                <p class="fw-semibold mb-1">The event was not saved. Check the highlighted fields.</p>
                <ul class="mb-0">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="col-12">
        <label class="form-label" for="title">Title</label>
        <input class="form-control{{ $invalid('title') }}" id="title" name="title" type="text"
               value="{{ $fieldValue('title') }}" required minlength="3" maxlength="120"
               @error('title') aria-invalid="true" @enderror>
        @error('title')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control{{ $invalid('description') }}" id="description" name="description"
                  rows="4" required minlength="20" maxlength="2000"
                  @error('description') aria-invalid="true" @enderror>{{ $fieldValue('description') }}</textarea>
        <div class="form-text">At least 20 characters; shown on the public event page.</div>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="category">Category</label>
        <select class="form-select{{ $invalid('category') }}" id="category" name="category" required
                @error('category') aria-invalid="true" @enderror>
            @foreach (\App\Models\Event::CATEGORIES as $category)
                <option value="{{ $category }}" @selected($fieldValue('category') === $category)>
                    {{ ucfirst($category) }}
                </option>
            @endforeach
        </select>
        @error('category')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="starts_at">Starts at</label>
        <input class="form-control{{ $invalid('starts_at') }}" id="starts_at" name="starts_at" type="datetime-local"
               value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}" required
               @error('starts_at') aria-invalid="true" @enderror>
        @error('starts_at')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="venue">Venue</label>
        <input class="form-control{{ $invalid('venue') }}" id="venue" name="venue" type="text"
               value="{{ $fieldValue('venue') }}" required minlength="3" maxlength="120"
               @error('venue') aria-invalid="true" @enderror>
        @error('venue')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3">
        <label class="form-label" for="capacity">Capacity</label>
        <input class="form-control{{ $invalid('capacity') }}" id="capacity" name="capacity" type="number"
               value="{{ $fieldValue('capacity') }}" required min="1" max="5000"
               aria-describedby="capacity-help" @error('capacity') aria-invalid="true" @enderror>
        <div class="form-text" id="capacity-help">
            @if ($isEdit)
                {{ $event->places_taken }} places already taken.
            @else
                Maximum number of registrations.
            @endif
        </div>
        @error('capacity')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3">
        <label class="form-label" for="status">Status</label>
        <select class="form-select{{ $invalid('status') }}" id="status" name="status" required
                @error('status') aria-invalid="true" @enderror>
            @foreach (\App\Models\Event::STATUSES as $status)
                <option value="{{ $status }}" @selected($fieldValue('status') === $status)>
                    {{ ucfirst($status) }}
                </option>
            @endforeach
        </select>
        <div class="form-text">Only published events appear publicly.</div>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 d-flex flex-wrap gap-3 mt-2">
        <button class="btn btn-brand" type="submit">{{ $isEdit ? 'Save changes' : 'Create event' }}</button>
        <a class="btn btn-outline-secondary"
           href="{{ $isEdit ? route('organizer.events.show', $event) : route('organizer.events.index') }}">Cancel</a>
    </div>
</form>
