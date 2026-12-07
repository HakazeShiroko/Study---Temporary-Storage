<?php

use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// Named GET route for the event list.
Route::get('/', [EventController::class, 'index'])->name('events.index');

// Named GET route for one event. The numeric constraint rejects /events/anything-else
// with a 404 before the controller is reached.
Route::get('/events/{event}', [EventController::class, 'show'])
    ->whereNumber('event')
    ->name('events.show');

// Registration interest is a state-changing request, so it is POST only and carries CSRF.
Route::post('/registrations', [RegistrationController::class, 'store'])
    ->name('registrations.store');
