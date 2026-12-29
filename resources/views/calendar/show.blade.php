@extends('layouts.master')

@section('title', $event->title.__(' | ប្រតិទិនសិក្សា'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    @include('calendar._styles')
@endpush

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => $info['icon'], 'title' => __('ព័ត៌មានព្រឹត្តិការណ៍'), 'subtitle' => __($info['label']).(app()->getLocale() === 'en' ? '' : ' · '.$info['en']),
        'crumbs' => [__('ប្រតិទិនសិក្សា') => route('calendar.index'), $event->title => null]])

    @error('event')
        <div class="alert alert-danger" style="border-radius:14px">{{ $message }}</div>
    @enderror

    <div class="ev-hero" style="--c: {{ $info['color'] }}">
        <span class="chip"><i class="fas {{ $info['icon'] }}" aria-hidden="true"></i> {{ __($info['label']) }}</span>
        <h2>{{ $event->title }}</h2>
        @if ($event->title_kh)<div style="opacity:.9">{{ $event->title_kh }}</div>@endif
    </div>

    <div class="lms-grid" style="grid-template-columns: minmax(0,2fr) minmax(0,1fr)">
        <div class="lms-card">
            <div class="lms-card-head"><h3>{{ __('ព័ត៌មានលម្អិត') }}</h3></div>
            <div class="lms-card-body">
                <dl class="cal-dl">
                    <dt><i class="fas fa-clock"></i> {{ __('ពេលវេលា') }}</dt>
                    <dd>
                        @if ($event->all_day)
                            {{ $event->starts_at->format('d/m/Y') }}@if ($event->ends_at && ! $event->ends_at->isSameDay($event->starts_at)) — {{ $event->ends_at->format('d/m/Y') }}@endif
                            <span class="lms-muted">{{ __('(ពេញមួយថ្ងៃ)') }}</span>
                        @else
                            {{ $event->starts_at->format('d/m/Y H:i') }}@if ($event->ends_at) — {{ $event->ends_at->isSameDay($event->starts_at) ? $event->ends_at->format('H:i') : $event->ends_at->format('d/m/Y H:i') }}@endif
                        @endif
                        <div class="lms-muted small">{{ $event->starts_at->diffForHumans() }}</div>
                    </dd>
                    @if ($event->location)<dt><i class="fas fa-map-marker-alt"></i> {{ __('ទីកន្លែង') }}</dt><dd>{{ $event->location }}</dd>@endif
                    <dt><i class="fas fa-users"></i> {{ __('សម្រាប់') }}</dt><dd>{{ __(\App\Models\Event::AUDIENCES[$event->audience] ?? $event->audience) }}</dd>
                    @if ($event->course)<dt><i class="fas fa-book"></i> {{ __('វគ្គសិក្សា') }}</dt><dd><span class="lms-code">{{ $event->course->course_code }}</span> {{ $event->course->course_name }}</dd>@endif
                    @if ($event->semester)<dt><i class="fas fa-columns"></i> {{ __('ឆមាស') }}</dt><dd>{{ $event->semester->label }}</dd>
                    @elseif ($event->academicYear)<dt><i class="fas fa-calendar"></i> {{ __('ឆ្នាំសិក្សា') }}</dt><dd>{{ $event->academicYear->year_name }}</dd>@endif
                    @if ($event->speaker)<dt><i class="fas fa-microphone"></i> {{ __('វាគ្មិន') }}</dt><dd>{{ $event->speaker }}</dd>@endif
                </dl>
                @if ($event->description)
                    <hr>
                    <div style="white-space:pre-line">{{ $event->description }}</div>
                @endif
            </div>
        </div>

        <div class="lms-card">
            <div class="lms-card-head"><h3>{{ __('ព័ត៌មានបន្ថែម') }}</h3></div>
            <div class="lms-card-body">
                <dl class="cal-dl" style="grid-template-columns: 110px 1fr">
                    <dt>{{ __('លេខកូដ') }}</dt><dd><span class="lms-code">{{ $event->event_code ?: '—' }}</span></dd>
                    <dt>{{ __('បង្កើតដោយ') }}</dt><dd>{{ $event->creator?->name ?? '—' }}</dd>
                    <dt>{{ __('បង្កើតពេល') }}</dt><dd>{{ $event->created_at?->format('d/m/Y H:i') }}</dd>
                    <dt>{{ __('អ្នកចុះឈ្មោះ') }}</dt><dd>{{ $event->rsvps()->count() }}</dd>
                </dl>
                <div class="d-flex flex-wrap" style="gap:8px">
                    <a href="{{ route('calendar.index', ['date' => $event->starts_at->toDateString()]) }}" class="btn-lms-soft"><i class="fas fa-calendar-alt" aria-hidden="true"></i> {{ __('មើលក្នុងប្រតិទិន') }}</a>
                    @can('update', $event)
                        <a href="{{ route('calendar.events.edit', $event) }}" class="btn-lms"><i class="fas fa-edit" aria-hidden="true"></i> {{ __('កែប្រែ') }}</a>
                    @endcan
                    @can('delete', $event)
                        <form method="POST" action="{{ route('calendar.events.destroy', $event) }}" onsubmit="return confirm(@js(__('លុបព្រឹត្តិការណ៍នេះ?')))">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-lms-soft text-danger"><i class="fas fa-trash" aria-hidden="true"></i> {{ __('លុប') }}</button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
