<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authentication and ownership arrive in Lab 7; Lab 4 keeps the organizer area open.
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'category' => ['required', 'string', Rule::in(Event::CATEGORIES)],
            'starts_at' => ['required', 'date'],
            'venue' => ['required', 'string', 'min:3', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:5000'],
            'status' => ['required', 'string', Rule::in(Event::STATUSES)],
        ];
    }

    /**
     * Capacity may not drop below the places already taken, and a moved start time must
     * stay in the future (an unchanged past start time is allowed so old records can be
     * edited).
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $event = $this->route('event');

            if (! $event instanceof Event) {
                return;
            }

            $taken = $event->registrations()->count();

            if ($this->integer('capacity') < $taken) {
                $validator->errors()->add(
                    'capacity',
                    "Capacity cannot be lower than the {$taken} registrations already taken."
                );
            }

            $newStart = $this->date('starts_at');
            $oldStart = $event->starts_at;

            if ($newStart !== null && ($oldStart === null || ! $newStart->equalTo($oldStart)) && $newStart->isPast()) {
                $validator->errors()->add('starts_at', 'A changed start date must be in the future.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Give the event a title.',
            'description.min' => 'The description must be at least 20 characters.',
            'category.in' => 'Choose one of the listed categories.',
            'capacity.min' => 'Capacity must be at least 1.',
            'status.in' => 'Choose draft, published or cancelled.',
        ];
    }
}
