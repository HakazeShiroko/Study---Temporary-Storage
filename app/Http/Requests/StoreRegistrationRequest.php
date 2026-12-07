<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $eventId = $this->integer('event_id');

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:254',
                Rule::unique('registrations', 'email')
                    ->where(fn ($query) => $query->where('event_id', $eventId)),
            ],
            'event_id' => ['required', 'integer', Rule::exists('events', 'id')],
            'attendance_mode' => ['required', 'string', Rule::in(Registration::ATTENDANCE_MODES)],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter the name the place should be held under.',
            'name.min' => 'Your full name must be at least 2 characters.',
            'name.max' => 'Your full name may not be longer than 120 characters.',
            'email.required' => 'Enter the email address we should use for the confirmation.',
            'email.email' => 'Enter a valid email address, for example name@campus.edu.',
            'email.unique' => 'That email address is already registered for this event.',
            'event_id.required' => 'Choose the event you want to attend.',
            'event_id.exists' => 'Choose one of the listed events.',
            'attendance_mode.required' => 'Choose how you will attend.',
            'attendance_mode.in' => 'Choose in person or online.',
            'terms.accepted' => 'You must accept the event code of conduct to register.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'full name',
            'email' => 'email address',
            'event_id' => 'event',
            'attendance_mode' => 'attendance mode',
            'terms' => 'code of conduct agreement',
        ];
    }

    /**
     * The event must exist and be published before the service is even called.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $event = Event::query()->find($this->integer('event_id'));

            if ($event !== null && $event->status !== 'published') {
                $validator->errors()->add('event_id', 'This event is not accepting registrations.');
            }
        });
    }
}
