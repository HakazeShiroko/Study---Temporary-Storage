<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Support\EventCatalog;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    /**
     * A valid submission only reaches this method: the Form Request redirects back with
     * old input and field errors before the controller runs.
     */
    public function store(StoreRegistrationRequest $request): View
    {
        $validated = $request->validated();

        $event = EventCatalog::find($validated['event_id']);

        abort_if($event === null, 404);

        return view('events.confirmation', [
            'registration' => [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'attendance_mode' => $validated['attendance_mode'],
            ],
            'event' => $event,
        ]);
    }
}
