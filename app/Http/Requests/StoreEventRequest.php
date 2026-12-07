<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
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
            'starts_at' => ['required', 'date', 'after:now'],
            'venue' => ['required', 'string', 'min:3', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:5000'],
            'status' => ['required', 'string', Rule::in(Event::STATUSES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Give the event a title.',
            'title.min' => 'The title must be at least 3 characters.',
            'description.required' => 'Describe the event for visitors.',
            'description.min' => 'The description must be at least 20 characters.',
            'category.in' => 'Choose one of the listed categories.',
            'starts_at.after' => 'The event must start in the future.',
            'capacity.required' => 'Set how many places the event has.',
            'capacity.min' => 'Capacity must be at least 1.',
            'capacity.max' => 'Capacity may not exceed 5000.',
            'status.in' => 'Choose draft, published or cancelled.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'starts_at' => 'start date and time',
            'venue' => 'venue',
            'capacity' => 'capacity',
        ];
    }
}
