<?php

namespace App\Http\Requests;

use App\Support\EventCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    /**
     * Any visitor may register interest; no account is required in Lab 3.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Allowlist of accepted fields. Anything not listed here is discarded.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'event_id' => ['required', 'integer', Rule::in(EventCatalog::ids())],
            'attendance_mode' => ['required', 'string', Rule::in(['in_person', 'online'])],
            'terms' => ['accepted'],
        ];
    }

    /**
     * Messages that tell the visitor what to change instead of exposing rule names.
     *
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
            'event_id.required' => 'Choose the event you want to attend.',
            'event_id.integer' => 'Choose one of the listed events.',
            'event_id.in' => 'Choose one of the listed events.',
            'attendance_mode.required' => 'Choose how you will attend.',
            'attendance_mode.in' => 'Choose in person or online.',
            'terms.accepted' => 'You must accept the event code of conduct to register.',
        ];
    }

    /**
     * Human-readable field names used inside the messages above.
     *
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
}
