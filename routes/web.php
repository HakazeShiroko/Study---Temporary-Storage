<?php

use App\Http\Controllers\EventAvailabilityController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\OrganizerEventController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// Public pages.
Route::get('/', [EventController::class, 'index'])->name('events.index');

Route::get('/events/{event}', [EventController::class, 'show'])
    ->whereNumber('event')
    ->name('events.show');

// JSON endpoint consumed by resources/js/modules/availability.js.
Route::get('/api/events/{event}/availability', [EventAvailabilityController::class, 'show'])
    ->whereNumber('event')
    ->name('events.availability');

// Registration: POST creates, GET shows the confirmation kept in the session.
Route::post('/registrations', [RegistrationController::class, 'store'])
    ->name('registrations.store');

Route::get('/registrations/confirmation', [RegistrationController::class, 'confirmation'])
    ->name('registrations.confirmation');

// Organizer CRUD. Authentication and ownership rules arrive in Lab 7.
Route::resource('organizer/events', OrganizerEventController::class)
    ->names('organizer.events');
