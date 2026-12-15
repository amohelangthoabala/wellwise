<?php

namespace App\Http\Requests\Admin;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRequest extends FormRequest
{
    public const TIMEZONES = ['Africa/Maseru', 'Africa/Johannesburg'];

    public function authorize(): bool
    {
        return $this->user()?->can('manage-events') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $speakers = $this->input('speakers');

        $this->merge([
            'slug' => str((string) $this->input('slug'))->slug()->toString(),
            'is_online' => $this->boolean('is_online'),
            'speakers' => is_array($speakers)
                ? array_values(array_filter($speakers, fn ($s) => is_array($s) && filled($s['name'] ?? null)))
                : [],
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $event = $this->route('event');
        $published = $this->input('status') === EventStatus::Published->value;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('events', 'slug')->ignore($event instanceof Event ? $event->id : null)],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'timezone' => ['required', Rule::in(self::TIMEZONES)],
            'starts_at' => ['nullable', 'date', Rule::requiredIf($published)],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'registration_deadline' => ['nullable', 'date', 'before_or_equal:starts_at'],
            'is_online' => ['boolean'],
            'location' => ['nullable', 'string', 'max:255', Rule::requiredIf($published && ! $this->boolean('is_online'))],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'fee_zar' => ['required', 'numeric', 'min:0', 'max:100000'],
            'eligibility' => ['nullable', 'string', 'max:1000'],
            'private_instructions' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['boolean'],
            'status' => ['required', Rule::enum(EventStatus::class)],
            'speakers' => ['array', 'max:12'],
            'speakers.*.name' => ['required', 'string', 'max:255'],
            'speakers.*.role' => ['nullable', 'string', 'max:255'],
            'speakers.*.bio' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'starts_at.required' => 'Set a start date and time before publishing.',
            'location.required' => 'Add a venue, or tick Online.',
            'slug.unique' => 'Another event already uses this web address.',
            'registration_deadline.before_or_equal' => 'Applications must close before the event starts.',
        ];
    }
}
