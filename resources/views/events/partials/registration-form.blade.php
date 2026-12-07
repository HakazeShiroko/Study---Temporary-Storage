@php
    $selected = old('event_id', $selectedEventId ?? null);
    $invalid = fn (string $field): string => $errors->has($field) ? ' is-invalid' : '';
@endphp

<form method="POST" action="{{ route('registrations.store') }}" class="row g-3"
      data-registration-form
      data-availability-url="{{ url('/api/events') }}">
    @csrf

    @if ($errors->any())
        <div class="col-12">
            <div class="alert alert-danger" id="validation-summary" role="alert" tabindex="-1" data-error-summary>
                <p class="fw-semibold mb-1">Check the highlighted fields and try again.</p>
                <ul class="mb-0">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="col-md-6">
        <label class="form-label" for="name">Full name</label>
        <input class="form-control{{ $invalid('name') }}" id="name" name="name" type="text"
               value="{{ old('name') }}" autocomplete="name" required minlength="2" maxlength="120"
               aria-describedby="name-help" data-counter-target="name-counter"
               @error('name') aria-invalid="true" @enderror>
        <div class="form-text d-flex justify-content-between" id="name-help">
            <span>The name the place should be held under.</span>
            <span id="name-counter" data-counter aria-hidden="true">0/120</span>
        </div>
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="email">Campus email</label>
        <input class="form-control{{ $invalid('email') }}" id="email" name="email" type="email"
               value="{{ old('email') }}" autocomplete="email" placeholder="name@campus.edu"
               required maxlength="254" @error('email') aria-invalid="true" @enderror>
        <div class="form-text">Used only for this registration.</div>
        <div class="form-text" data-email-hint hidden></div>
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label class="form-label" for="event_id">Event</label>
        <select class="form-select{{ $invalid('event_id') }}" id="event_id" name="event_id" required
                aria-describedby="event-help" data-event-select
                @error('event_id') aria-invalid="true" @enderror>
            <option value="">Choose an event</option>
            @foreach ($events as $event)
                <option value="{{ $event->id }}" @selected((string) $selected === (string) $event->id)>
                    {{ $event->title }} - {{ $event->starts_at->format('D j M, H:i') }}@if ($event->places_left <= 0) (full)@endif
                </option>
            @endforeach
        </select>
        <div class="form-text" id="event-help" data-availability-status aria-live="polite">
            Choose an event to see how many places are left.
        </div>
        @error('event_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <fieldset class="col-12">
        <legend class="form-label fs-6 mb-2">How will you attend?</legend>
        <div class="d-flex flex-wrap gap-4">
            <div class="form-check">
                <input class="form-check-input{{ $invalid('attendance_mode') }}" type="radio" name="attendance_mode"
                       id="attendance_mode_in_person" value="in_person" required
                       @checked(old('attendance_mode') === 'in_person')>
                <label class="form-check-label" for="attendance_mode_in_person">In person on campus</label>
            </div>
            <div class="form-check">
                <input class="form-check-input{{ $invalid('attendance_mode') }}" type="radio" name="attendance_mode"
                       id="attendance_mode_online" value="online"
                       @checked(old('attendance_mode') === 'online')>
                <label class="form-check-label" for="attendance_mode_online">Online stream</label>
            </div>
        </div>
        <p class="form-text mb-0" data-attendance-detail hidden></p>
        @error('attendance_mode')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </fieldset>

    <div class="col-12">
        <div class="form-check">
            <input class="form-check-input{{ $invalid('terms') }}" type="checkbox" value="1"
                   id="terms" name="terms" required @checked(old('terms'))>
            <label class="form-check-label" for="terms">
                I accept the event code of conduct and agree to be contacted about this registration.
            </label>
            @error('terms')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-12 d-flex flex-wrap align-items-center gap-3">
        <button class="btn btn-brand btn-lg" type="submit">Register interest</button>
        <span class="small text-body-secondary">Every submission is validated again on the server.</span>
    </div>
</form>
