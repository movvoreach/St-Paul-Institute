<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CalendarEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('calendar.manage');
    }

    protected function prepareForValidation(): void
    {
        $allDay = $this->boolean('all_day');
        $this->merge([
            'all_day' => $allDay,
            'ends_on' => $this->input('ends_on') ?: null,
            'starts_time' => $allDay ? null : ($this->input('starts_time') ?: '08:00'),
            'ends_time' => $allDay ? null : ($this->input('ends_time') ?: null),
        ]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'title_kh' => ['nullable', 'string', 'max:255'],
            'event_type' => ['required', Rule::in(array_keys(Event::TYPES))],
            'audience' => ['required', Rule::in(array_keys(Event::AUDIENCES))],
            'all_day' => ['boolean'],
            'starts_on' => ['required', 'date'],
            'starts_time' => ['nullable', 'date_format:H:i'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'ends_time' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,academic_year_id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,semester_id'],
            'course_id' => ['nullable', 'integer', 'exists:courses,course_id'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => __('ចំណងជើង'), 'starts_on' => __('ថ្ងៃចាប់ផ្ដើម'), 'ends_on' => __('ថ្ងៃបញ្ចប់'), 'event_type' => __('ប្រភេទ')];
    }

    /** Values ready for the events table. */
    public function eventData(): array
    {
        $d = $this->validated();
        $start = \Illuminate\Support\Carbon::parse($d['starts_on'].' '.($d['all_day'] ? '00:00' : $d['starts_time']));
        $end = null;
        if ($d['ends_on'] || $d['ends_time']) {
            $end = \Illuminate\Support\Carbon::parse(($d['ends_on'] ?? $d['starts_on']).' '.($d['all_day'] ? '23:59' : ($d['ends_time'] ?? '23:59')));
            if ($end->lt($start)) {
                $end = null;
            }
        }
        $semester = ! empty($d['semester_id']) ? \App\Models\Semester::find($d['semester_id']) : null;

        return [
            'title' => $d['title'],
            'title_kh' => $d['title_kh'] ?? null,
            'event_type' => $d['event_type'],
            'category' => Event::TYPES[$d['event_type']]['category'],
            'audience' => $d['audience'],
            'all_day' => $d['all_day'],
            'starts_at' => $start,
            'ends_at' => $end,
            'location' => $d['location'] ?? null,
            'description' => $d['description'] ?? null,
            'semester_id' => $semester?->semester_id,
            'academic_year_id' => $semester?->academic_year_id ?? ($d['academic_year_id'] ?? null),
            'course_id' => $d['course_id'] ?? null,
        ];
    }
}
