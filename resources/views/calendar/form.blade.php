@extends('layouts.master')

@php
    $editing = $event->exists;
    $title = $editing ? __('កែប្រែព្រឹត្តិការណ៍') : __('បន្ថែមព្រឹត្តិការណ៍');
    $allDay = (bool) old('all_day', $event->all_day ?? true);
    $startsOn = old('starts_on', $event->starts_at?->toDateString());
    $startsTime = old('starts_time', $event->starts_at && ! $event->all_day ? $event->starts_at->format('H:i') : '08:00');
    $endsOn = old('ends_on', $event->ends_at?->toDateString());
    $endsTime = old('ends_time', $event->ends_at && ! $event->all_day ? $event->ends_at->format('H:i') : '');
@endphp

@section('title', $title.' | LMS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    @include('calendar._styles')
@endpush

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => $editing ? 'fa-edit' : 'fa-calendar-plus', 'title' => $title, 'subtitle' => __('ព្រឹត្តិការណ៍ ការប្រឡង ថ្ងៃឈប់សម្រាក ឬសេចក្ដីជូនដំណឹងសិក្សា'),
        'crumbs' => [__('ប្រតិទិនសិក្សា') => route('calendar.index'), $title => null]])

    <form method="POST" action="{{ $editing ? route('calendar.events.update', $event) : route('calendar.events.store') }}" class="lms-card">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="lms-card-body">
            <div class="form-group">
                <label>{{ __('ប្រភេទ') }} <span class="text-danger">*</span></label>
                <div class="type-picker" role="radiogroup">
                    @foreach ($types as $key => $t)
                        <label style="--c: {{ $t['color'] }}">
                            <input type="radio" name="event_type" value="{{ $key }}" @checked(old('event_type', $event->event_type ?: 'event') === $key) required>
                            <span><i class="fas {{ $t['icon'] }}" aria-hidden="true"></i> {{ __($t['label']) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="title">{{ __('ចំណងជើង (English / Latin)') }} <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $event->title) }}" required maxlength="255" placeholder="e.g. Final examination — Semester 1">
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-6">
                    <label for="title_kh">{{ __('ចំណងជើង (ខ្មែរ)') }}</label>
                    <input type="text" name="title_kh" id="title_kh" class="form-control" value="{{ old('title_kh', $event->title_kh) }}" maxlength="255" placeholder="{{ __('ឧ. ការប្រឡងបញ្ចប់ឆមាសទី១') }}">
                </div>
            </div>

            <div class="custom-control custom-switch mb-3">
                <input type="hidden" name="all_day" value="0">
                <input type="checkbox" class="custom-control-input" id="all_day" name="all_day" value="1" @checked($allDay)>
                <label class="custom-control-label" for="all_day">{{ __('ពេញមួយថ្ងៃ (All day)') }}</label>
            </div>

            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="starts_on">{{ __('ថ្ងៃចាប់ផ្ដើម') }} <span class="text-danger">*</span></label>
                    <input type="date" name="starts_on" id="starts_on" class="form-control @error('starts_on') is-invalid @enderror" value="{{ $startsOn }}" required>
                    @error('starts_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-3 time-field">
                    <label for="starts_time">{{ __('ម៉ោងចាប់ផ្ដើម') }}</label>
                    <input type="time" name="starts_time" id="starts_time" class="form-control" value="{{ $startsTime }}">
                </div>
                <div class="form-group col-md-3">
                    <label for="ends_on">{{ __('ថ្ងៃបញ្ចប់') }}</label>
                    <input type="date" name="ends_on" id="ends_on" class="form-control @error('ends_on') is-invalid @enderror" value="{{ $endsOn }}">
                    @error('ends_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="lms-muted">{{ __('ទុកទទេ បើត្រឹមតែមួយថ្ងៃ') }}</small>
                </div>
                <div class="form-group col-md-3 time-field">
                    <label for="ends_time">{{ __('ម៉ោងបញ្ចប់') }}</label>
                    <input type="time" name="ends_time" id="ends_time" class="form-control" value="{{ $endsTime }}">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="audience">{{ __('សម្រាប់') }} <span class="text-danger">*</span></label>
                    <select name="audience" id="audience" class="form-control" required>
                        @foreach ($audiences as $key => $label)
                            <option value="{{ $key }}" @selected(old('audience', $event->audience ?: 'all') === $key)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label for="semester_id">{{ __('ឆមាស') }}</label>
                    <select name="semester_id" id="semester_id" class="form-control">
                        <option value="">— {{ __('មិនជាប់ឆមាស') }} —</option>
                        @foreach ($years as $y)
                            <optgroup label="{{ $y->year_name }}">
                                @foreach ($y->semesters as $s)
                                    <option value="{{ $s->semester_id }}" @selected((int) old('semester_id', $event->semester_id) === $s->semester_id)>{{ $s->semester_name }} ({{ $s->start_date->format('d/m/Y') }} — {{ $s->end_date->format('d/m/Y') }})</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label for="academic_year_id">{{ __('ឆ្នាំសិក្សា') }}</label>
                    <select name="academic_year_id" id="academic_year_id" class="form-control">
                        <option value="">— {{ __('ស្វ័យប្រវត្តិ') }} —</option>
                        @foreach ($years as $y)
                            <option value="{{ $y->academic_year_id }}" @selected((int) old('academic_year_id', $event->academic_year_id) === $y->academic_year_id)>{{ $y->year_name }}</option>
                        @endforeach
                    </select>
                    <small class="lms-muted">{{ __('យកតាមឆមាស បើបានជ្រើស') }}</small>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="course_id">{{ __('វគ្គសិក្សា (ស្រេចចិត្ត)') }}</label>
                    <select name="course_id" id="course_id" class="form-control select2bs4">
                        <option value="">— {{ __('ទាំងសាកលវិទ្យាល័យ') }} —</option>
                        @foreach ($courses as $c)
                            <option value="{{ $c->course_id }}" @selected((int) old('course_id', $event->course_id) === $c->course_id)>{{ $c->course_code }} — {{ $c->course_name }}</option>
                        @endforeach
                    </select>
                    <small class="lms-muted">{{ __('បើជ្រើសវគ្គ មានតែគ្រូ និងនិស្សិតក្នុងវគ្គនោះប៉ុណ្ណោះដែលឃើញ') }}</small>
                </div>
                <div class="form-group col-md-6">
                    <label for="location">{{ __('ទីកន្លែង') }}</label>
                    <input type="text" name="location" id="location" class="form-control" value="{{ old('location', $event->location) }}" maxlength="255" placeholder="{{ __('ឧ. សាល A · បន្ទប់ 204') }}">
                </div>
            </div>

            <div class="form-group mb-0">
                <label for="description">{{ __('ការពិពណ៌នា') }}</label>
                <textarea name="description" id="description" rows="4" class="form-control" maxlength="5000">{{ old('description', $event->description) }}</textarea>
            </div>
        </div>
        <div class="lms-card-body d-flex justify-content-between flex-wrap" style="gap:8px;border-top:1px solid #f1f5f9">
            <a href="{{ $editing ? route('calendar.events.show', $event) : route('calendar.index') }}" class="btn-lms-soft">{{ __('បោះបង់') }}</a>
            <button type="submit" class="btn-lms"><i class="fas fa-save" aria-hidden="true"></i> {{ $editing ? __('រក្សាទុកការកែប្រែ') : __('បន្ថែមទៅប្រតិទិន') }}</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const box = document.getElementById('all_day');
    const sync = () => document.querySelectorAll('.time-field').forEach(f => f.style.display = box.checked ? 'none' : '');
    box.addEventListener('change', sync);
    sync();
})();
</script>
@endpush
