@extends('layouts.master')

@section('title', __($meta['kh']).' | LMS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .rpt-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .rpt-table th { white-space: nowrap; }
        .rpt-table td { white-space: nowrap; }
        .rpt-table td.num { text-align: right; font-variant-numeric: tabular-nums; }
        .rpt-type-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
        .rpt-type-tabs a { padding: 7px 14px; border-radius: 99px; background: #fff; border: 1px solid #e5e7eb; color: #475569; font-weight: 600; font-size: 13.5px; text-decoration: none; }
        .rpt-type-tabs a.active { background: #0568a0; border-color: #0568a0; color: #fff; }
    </style>
@endpush

@php
    $f = $filters;
    $has = fn (string ...$keys) => in_array($type, $keys, true);
    $statusOptions = $type === 'students'
        ? ['active' => __('សកម្ម (Active)'), 'inactive' => __('អសកម្ម (Inactive)'), 'archived' => __('បណ្ណសារ (Archived)')]
        : ['studying' => __('កំពុងសិក្សា'), 'completed' => __('បានបញ្ចប់'), 'dropped' => __('បោះបង់'), 'needs_review' => __('ខ្វះឆ្នាំ/ឆមាស (Needs review)')];
    $exportQuery = array_filter($f, fn ($v) => $v !== null && $v !== '');
    $s = $report['summary'];
@endphp

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => $meta['icon'], 'title' => __($meta['kh']), 'subtitle' => __($meta['desc']),
        'crumbs' => [__('របាយការណ៍') => route('reports.index'), $meta['en'] => null]])

    <nav class="rpt-type-tabs" aria-label="Report type">
        @foreach (\App\Services\ReportService::TYPES as $key => $t)
            <a href="{{ route('reports.show', $key) }}" class="{{ $key === $type ? 'active' : '' }}"><i class="fas {{ $t['icon'] }} mr-1"></i>{{ $t['en'] }}</a>
        @endforeach
    </nav>

    <form method="GET" class="lms-card lms-filter">
        @if ($has('students', 'enrollments', 'grades', 'attendance'))
            <div class="field grow">
                <label for="course_id">{{ __('វគ្គសិក្សា') }}{{ $type === 'grades' ? ' *' : '' }}</label>
                <select name="course_id" id="course_id" class="form-control" @if ($type === 'grades') required @endif>
                    <option value="">{{ $type === 'grades' ? __('— ជ្រើសរើសវគ្គ —') : __('ទាំងអស់') }}</option>
                    @foreach ($courses as $c)<option value="{{ $c->course_id }}" @selected(($f['course_id'] ?? null) == $c->course_id)>{{ $c->course_code }} — {{ $c->course_name }}</option>@endforeach
                </select>
            </div>
        @endif
        @if ($has('students'))
            <div class="field"><label for="department_id">{{ __('ជំនាញ') }}</label>
                <select name="department_id" id="department_id" class="form-control"><option value="">{{ __('ទាំងអស់') }}</option>
                    @foreach ($programs as $p)<option value="{{ $p->department_id }}" @selected(($f['department_id'] ?? null) == $p->department_id)>{{ $p->department_name }}</option>@endforeach
                </select></div>
            <div class="field"><label for="year_level">{{ __('ឆ្នាំទី') }}</label>
                <select name="year_level" id="year_level" class="form-control"><option value="">{{ __('ទាំងអស់') }}</option>
                    @foreach (\App\Models\Student::YEAR_LEVELS as $l => $label)<option value="{{ $l }}" @selected(($f['year_level'] ?? null) == $l)>{{ __($label) }}</option>@endforeach
                </select></div>
        @endif
        @if ($has('enrollments'))
            <div class="field"><label for="academic_year_id">{{ __('ឆ្នាំសិក្សា') }}</label>
                <select name="academic_year_id" id="academic_year_id" class="form-control"><option value="">{{ __('ទាំងអស់') }}</option>
                    @foreach ($years as $y)<option value="{{ $y->academic_year_id }}" @selected(($f['academic_year_id'] ?? null) == $y->academic_year_id)>{{ $y->year_name }}</option>@endforeach
                </select></div>
            <div class="field"><label for="semester_id">{{ __('ឆមាស') }}</label>
                <select name="semester_id" id="semester_id" class="form-control"><option value="">{{ __('ទាំងអស់') }}</option>
                    @foreach ($semesters as $sem)<option value="{{ $sem->semester_id }}" @selected(($f['semester_id'] ?? null) == $sem->semester_id)>{{ $sem->label }}</option>@endforeach
                </select></div>
        @endif
        @if ($has('students', 'enrollments'))
            <div class="field"><label for="status">{{ __('ស្ថានភាព') }}</label>
                <select name="status" id="status" class="form-control"><option value="">{{ $type === 'students' ? __('មិនរាប់បណ្ណសារ') : __('ទាំងអស់') }}</option>
                    @foreach ($statusOptions as $k => $label)<option value="{{ $k }}" @selected(($f['status'] ?? null) === $k)>{{ $label }}</option>@endforeach
                </select></div>
        @endif
        @if ($has('enrollments', 'attendance'))
            <div class="field"><label for="from">{{ __('ពីថ្ងៃ') }}</label><input type="date" name="from" id="from" class="form-control" value="{{ $f['from'] ?? '' }}"></div>
            <div class="field"><label for="to">{{ __('ដល់ថ្ងៃ') }}</label><input type="date" name="to" id="to" class="form-control" value="{{ $f['to'] ?? '' }}"></div>
        @endif
        <button class="btn-lms" style="height:42px"><i class="fas fa-filter"></i> {{ __('បង្ហាញ') }}</button>
        @if ($exportQuery)<a href="{{ route('reports.show', $type) }}" class="btn-lms-soft" style="height:42px;display:inline-flex;align-items:center">{{ __('សម្អាត') }}</a>@endif
    </form>

    @if (! empty($report['needs']))
        <div class="lms-card"><div class="lms-empty"><i class="fas fa-hand-pointer"></i> {{ __('សូមជ្រើសរើសវគ្គសិក្សា ដើម្បីមើលសៀវភៅពិន្ទុ។ (Choose a course.)') }}</div></div>
    @else
        <div class="lms-stats">
            <div class="lms-stat hero"><span class="ico"><i class="fas fa-list"></i></span><div class="label">{{ __('ចំនួនជួរ') }}</div><div class="value">{{ number_format($s['total'] ?? 0) }}</div></div>
            @if ($type === 'enrollments')
                <div class="lms-stat info"><span class="ico"><i class="fas fa-book-reader"></i></span><div class="label">{{ __('កំពុងសិក្សា') }}</div><div class="value">{{ $s['studying'] ?? 0 }}</div></div>
                <div class="lms-stat ok"><span class="ico"><i class="fas fa-check"></i></span><div class="label">{{ __('បានបញ្ចប់') }}</div><div class="value">{{ $s['completed'] ?? 0 }}</div></div>
                <div class="lms-stat bad"><span class="ico"><i class="fas fa-times"></i></span><div class="label">{{ __('បោះបង់') }}</div><div class="value">{{ $s['dropped'] ?? 0 }}</div></div>
            @elseif ($type === 'grades')
                <div class="lms-stat info"><span class="ico"><i class="fas fa-chart-line"></i></span><div class="label">{{ __('មធ្យមភាគ') }}</div><div class="value">{{ $s['average'] ?? '—' }}<small>{{ isset($s['average']) ? '%' : '' }}</small></div></div>
                <div class="lms-stat ok"><span class="ico"><i class="fas fa-check"></i></span><div class="label">{{ __('ជាប់') }}</div><div class="value">{{ $s['pass'] }}<small> / {{ $s['graded'] }}</small></div></div>
                <div class="lms-stat mute"><span class="ico"><i class="fas fa-lock"></i></span><div class="label">{{ __('លទ្ធផលផ្លូវការ') }}</div><div class="value">{{ $s['finalized'] }}</div></div>
            @elseif ($type === 'attendance')
                <div class="lms-stat info"><span class="ico"><i class="fas fa-calendar-day"></i></span><div class="label">{{ __('វត្តមានដែលបានកត់') }}</div><div class="value">{{ number_format($s['sessions']) }}</div></div>
                <div class="lms-stat ok"><span class="ico"><i class="fas fa-percent"></i></span><div class="label">{{ __('អត្រាវត្តមាន') }}</div><div class="value">{{ $s['rate'] ?? '—' }}<small>{{ isset($s['rate']) ? '%' : '' }}</small></div></div>
            @endif
        </div>

        <div class="lms-card">
            <div class="lms-card-head">
                <h3><i class="fas fa-table text-primary mr-1"></i> {{ $meta['en'] }}</h3>
                @if ($canExport)
                    <div class="rpt-actions">
                        <a href="{{ route('reports.export', ['type' => $type, 'format' => 'xlsx'] + $exportQuery) }}" class="btn-lms"><i class="fas fa-file-excel"></i> Excel</a>
                        <a href="{{ route('reports.export', ['type' => $type, 'format' => 'csv'] + $exportQuery) }}" class="btn-lms-soft"><i class="fas fa-file-csv"></i> CSV</a>
                        <a href="{{ route('reports.print', ['type' => $type] + $exportQuery) }}" target="_blank" rel="noopener" class="btn-lms-soft"><i class="fas fa-file-pdf"></i> {{ __('PDF / បោះពុម្ព') }}</a>
                    </div>
                @endif
            </div>
            <div class="table-responsive">
                <table class="lms-table rpt-table">
                    <thead><tr>@foreach ($report['columns'] as $col)<th>{{ $col }}</th>@endforeach</tr></thead>
                    <tbody>
                    @forelse ($rows as $row)
                        <tr>@foreach ($row as $v)<td class="{{ is_int($v) || is_float($v) ? 'num' : '' }}">{{ $v === null || $v === '' ? '—' : $v }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="{{ count($report['columns']) }}"><div class="lms-empty"><i class="fas fa-inbox"></i> {{ __('គ្មានទិន្នន័យតាមតម្រងនេះទេ។') }}</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($paginator && $paginator->hasPages())<div class="lms-card-body">{{ $paginator->links('pagination::bootstrap-4') }}</div>@endif
        </div>
    @endif
</div>
@endsection
