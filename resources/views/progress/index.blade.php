@extends('layouts.master')

@section('title', __('វឌ្ឍនភាពសិក្សា | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
@endpush

@php $tone = fn ($v) => $v === null ? '' : ($v < 40 ? 'bad' : ($v < 70 ? 'warn' : '')); @endphp

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-chart-line', 'title' => __('វឌ្ឍនភាពសិក្សា'), 'subtitle' => $course ? $course->course_code.' · '.$course->course_name : __('ការបញ្ចប់មេរៀនរបស់និស្សិត តាមវគ្គសិក្សា (Learning progress)'),
        'crumbs' => $course ? [__('វឌ្ឍនភាពសិក្សា') => route('progress.index'), $course->course_code => null] : [__('វឌ្ឍនភាពសិក្សា') => null]])

    <form method="GET" action="{{ route('progress.index') }}" class="lms-card lms-filter">
        @include('partials.lms.course-select', ['courseId' => $course?->course_id])
        @if ($course)
            <a href="{{ route('progress.index') }}" class="lms-chip"><i class="fas fa-th-large"></i> {{ __('វគ្គទាំងអស់') }}</a>
        @endif
    </form>

    @if (! $course)
        {{-- Overview of every course --}}
        <div class="lms-stats mt-3">
            <div class="lms-stat hero"><span class="ico"><i class="fas fa-percentage"></i></span><div class="label">{{ __('ការបញ្ចប់មធ្យម') }}</div><div class="value">{{ $stats['avg'] ?? '—' }}<small>{{ $stats['avg'] !== null ? '%' : '' }}</small></div></div>
            <div class="lms-stat info"><span class="ico"><i class="fas fa-layer-group"></i></span><div class="label">{{ __('វគ្គសិក្សា') }}</div><div class="value">{{ $stats['courses'] }}</div></div>
            <div class="lms-stat mute"><span class="ico"><i class="fas fa-user-graduate"></i></span><div class="label">{{ __('ការចុះឈ្មោះ') }}</div><div class="value">{{ $stats['students'] }}</div></div>
            <div class="lms-stat ok"><span class="ico"><i class="fas fa-flag-checkered"></i></span><div class="label">{{ __('បានបញ្ចប់វគ្គ') }}</div><div class="value">{{ $stats['finished'] }}</div></div>
            <div class="lms-stat warn"><span class="ico"><i class="fas fa-bolt"></i></span><div class="label">{{ __('សកម្ម ៧ ថ្ងៃចុងក្រោយ') }}</div><div class="value">{{ $stats['active'] }}</div></div>
        </div>

        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-layer-group text-primary mr-1"></i> {{ __('វគ្គសិក្សាទាំងអស់') }}</h3></div>
            @if ($rows->isEmpty())
                <div class="lms-empty"><i class="fas fa-chart-line"></i>{{ __('មិនទាន់មានការចុះឈ្មោះទេ។') }}</div>
            @else
                <table class="lms-table datatable" style="width:100%">
                    <thead><tr><th>{{ __('វគ្គសិក្សា') }}</th><th>{{ __('និស្សិត') }}</th><th>{{ __('មេរៀន') }}</th><th>{{ __('ការបញ្ចប់មធ្យម') }}</th><th>{{ __('បានបញ្ចប់') }}</th><th>{{ __('សកម្មភាពចុងក្រោយ') }}</th><th>{{ __('សកម្មភាព') }}</th></tr></thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr>
                                <td data-order="{{ $r['course']->course_code }}">
                                    <a href="{{ route('progress.index', ['course_id' => $r['course']->course_id]) }}" style="font-weight:700;color:#111827">{{ $r['course']->course_name }}</a>
                                    <div><span class="lms-code">{{ $r['course']->course_code }}</span></div>
                                </td>
                                <td>{{ $r['students'] }}</td>
                                <td>{{ $r['lessons'] }}</td>
                                <td data-order="{{ $r['avg'] ?? -1 }}">
                                    @if ($r['avg'] !== null)
                                        <div class="lms-metric"><div class="top">{{ $r['avg'] }}%</div><div class="lms-bar {{ $tone($r['avg']) }}"><span style="width: {{ $r['avg'] }}%"></span></div></div>
                                    @else
                                        <span class="lms-muted">—</span>
                                    @endif
                                </td>
                                <td data-order="{{ $r['finished'] }}">{{ $r['finished'] }} <span class="lms-muted">/ {{ $r['students'] }}</span></td>
                                <td data-order="{{ $r['last'] ? strtotime($r['last']) : 0 }}" class="lms-muted" style="font-size:13px">{{ $r['last'] ? \Carbon\Carbon::parse($r['last'])->diffForHumans() : '—' }}</td>
                                <td><a href="{{ route('progress.index', ['course_id' => $r['course']->course_id]) }}" class="btn-lms-soft"><i class="fas fa-users text-success"></i> {{ __('និស្សិត') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @else
        {{-- One course: every student --}}
        <div class="lms-stats mt-3">
            <div class="lms-stat hero"><span class="ico"><i class="fas fa-percentage"></i></span><div class="label">{{ __('ការបញ្ចប់មធ្យម') }}</div><div class="value">{{ $stats['avg'] ?? '—' }}<small>{{ $stats['avg'] !== null ? '%' : '' }}</small></div></div>
            <div class="lms-stat info"><span class="ico"><i class="fas fa-user-graduate"></i></span><div class="label">{{ __('និស្សិត') }}</div><div class="value">{{ $stats['students'] }}</div></div>
            <div class="lms-stat mute"><span class="ico"><i class="fas fa-book-open"></i></span><div class="label">{{ __('មេរៀន') }}</div><div class="value">{{ $stats['lessons'] }}</div></div>
            <div class="lms-stat ok"><span class="ico"><i class="fas fa-flag-checkered"></i></span><div class="label">{{ __('បានបញ្ចប់') }}</div><div class="value">{{ $stats['finished'] }}</div></div>
            <div class="lms-stat bad"><span class="ico"><i class="fas fa-hourglass-start"></i></span><div class="label">{{ __('មិនទាន់ចាប់ផ្តើម') }}</div><div class="value">{{ $stats['not_started'] }}</div></div>
        </div>

        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-users text-primary mr-1"></i> {{ __('និស្សិតក្នុងវគ្គ') }}</h3></div>
            @if ($students->isEmpty())
                <div class="lms-empty"><i class="fas fa-user-slash"></i>{{ __('មិនមាននិស្សិតក្នុងវគ្គនេះទេ។') }}</div>
            @else
                <table class="lms-table datatable" style="width:100%">
                    <thead><tr><th>{{ __('និស្សិត') }}</th><th>{{ __('មេរៀនបានបញ្ចប់') }}</th><th>{{ __('តេស្ត') }}</th><th>{{ __('កិច្ចការ') }}</th><th>{{ __('សកម្មភាពចុងក្រោយ') }}</th></tr></thead>
                    <tbody>
                        @foreach ($students as $s)
                            <tr>
                                <td data-order="{{ $s['name'] }}">
                                    <div class="lms-person">
                                        <span class="lms-avatar">{{ mb_substr($s['name_kh'] ?: $s['name'], 0, 1) }}</span>
                                        <div style="min-width:0">
                                            <div class="kh text-truncate">{{ $s['name_kh'] ?: $s['name'] }}</div>
                                            <div class="latin text-truncate">{{ $s['name'] }} · <span class="lms-code">{{ $s['code'] }}</span>
                                                @unless ($s['has_account'])<span class="pill late ml-1" title="{{ __('គ្មានគណនីចូលប្រព័ន្ធ') }}">{{ __('គ្មានគណនី') }}</span>@endunless</div>
                                        </div>
                                    </div>
                                </td>
                                <td data-order="{{ $s['percent'] }}">
                                    <div class="lms-metric"><div class="top">{{ $s['percent'] }}% <small>{{ $s['done'] }}/{{ $s['total'] }}</small></div><div class="lms-bar {{ $tone($s['percent']) }}"><span style="width: {{ $s['percent'] }}%"></span></div></div>
                                </td>
                                <td data-order="{{ $s['quiz'] ?? -1 }}">{!! $s['quiz'] !== null ? '<b>'.$s['quiz'].'%</b>' : '<span class="lms-muted">—</span>' !!}</td>
                                <td data-order="{{ $s['homework'] }}">{{ $s['homework'] }} <span class="lms-muted">/ {{ $s['homework_total'] }}</span></td>
                                <td data-order="{{ $s['last'] ? strtotime($s['last']) : 0 }}" class="lms-muted" style="font-size:13px">{{ $s['last'] ? \Carbon\Carbon::parse($s['last'])->diffForHumans() : __('មិនទាន់ចាប់ផ្តើម') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif
</div>
@endsection
