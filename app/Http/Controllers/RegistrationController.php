<?php

namespace App\Http\Controllers;

use App\Exceptions\RegistrationRejected;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrations,
    ) {}

    /**
     * Post-redirect-get: a valid registration is stored, then the browser is redirected so
     * refreshing the confirmation page cannot submit the form twice.
     */
    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $event = Event::query()->findOrFail($validated['event_id']);

        try {
            $registration = $this->registrations->register($event, $validated);
        } catch (RegistrationRejected $rejected) {
            throw ValidationException::withMessages([
                $rejected->field => $rejected->getMessage(),
            ]);
        }

        $request->session()->put('registration_id', $registration->getKey());

        return redirect()
            ->route('registrations.confirmation')
            ->with('status', 'Your place is confirmed.');
    }

    /**
     * Shows the registration stored in this session; nothing is exposed by guessing an id.
     */
    public function confirmation(Request $request): View
    {
        $registration = Registration::query()
            ->with('event')
            ->find($request->session()->get('registration_id'));

        abort_if($registration === null, 404);

        return view('events.confirmation', ['registration' => $registration]);
    }
}
