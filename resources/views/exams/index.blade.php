@extends('layouts.master')

@section('title', __('តេស្ត និងប្រឡង | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
@endpush

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-question-circle', 'title' => __('តេស្ត និងប្រឡង'), 'subtitle' => __('លទ្ធផលតេស្តរបស់និស្សិត តាមវគ្គសិក្សា (Quizzes & exams)')])

    <form method="GET" action="{{ route('exams.index') }}" class="lms-card lms-filter">
        @include('partials.lms.course-select')
        <div class="lms-muted" style="font-size:12px;max-width:260px"><i class="fas fa-mobile-alt"></i> {{ __('តេស្តថ្មីបង្កើតក្នុងកម្មវិធីគ្រូ (Teacher app → Quiz builder)។') }}</div>
    </form>

    <div class="lms-stats mt-3">
        <div class="lms-stat hero"><span class="ico"><i class="fas fa-question"></i></span><div class="label">{{ __('តេស្តសរុប') }}</div><div class="value">{{ $stats['total'] }}</div></div>
        <div class="lms-stat info"><span class="ico"><i class="fas fa-redo"></i></span><div class="label">{{ __('ការធ្វើតេស្ត') }}</div><div class="value">{{ $stats['attempts'] }}</div></div>
        <div class="lms-stat ok"><span class="ico"><i class="fas fa-chart-line"></i></span><div class="label">{{ __('ពិន្ទុមធ្យម') }}</div><div class="value">{{ $stats['avg'] ?? '—' }}<small>{{ $stats['avg'] !== null ? '%' : '' }}</small></div></div>
        <div class="lms-stat warn"><span class="ico"><i class="fas fa-trophy"></i></span><div class="label">{{ __('អត្រាជាប់') }}</div><div class="value">{{ $stats['pass_rate'] ?? '—' }}<small>{{ $stats['pass_rate'] !== null ? '%' : '' }}</small></div></div>
    </div>

    <div class="lms-card">
        <div class="lms-card-head"><h3><i class="fas fa-list text-primary mr-1"></i> {{ __('បញ្ជីតេស្ត') }} <span class="lms-code ml-1">{{ $rows->count() }}</span></h3></div>
        @if ($rows->isEmpty())
            <div class="lms-empty"><i class="fas fa-question"></i>{{ __('មិនទាន់មានតេស្តទេ។') }}</div>
        @else
            <table class="lms-table datatable" style="width:100%">
                <thead><tr><th>{{ __('តេស្ត') }}</th><th>{{ __('វគ្គសិក្សា') }}</th><th>{{ __('ព័ត៌មាន') }}</th><th>{{ __('និស្សិតបានធ្វើ') }}</th><th>{{ __('ពិន្ទុមធ្យម') }}</th><th>{{ __('ជាប់') }}</th><th>{{ __('សកម្មភាព') }}</th></tr></thead>
                <tbody>
                    @foreach ($rows as $r)
                        @php
                            $q = $r['quiz'];
                            $took = $r['enrolled'] ? min(100, (int) round($r['students'] / $r['enrolled'] * 100)) : 0;
                            $passPct = $r['students'] ? (int) round($r['passed'] / $r['students'] * 100) : null;
                        @endphp
                        <tr>
                            <td data-order="{{ $q->title }}">
                                <a href="{{ route('exams.show', $q) }}" style="font-weight:700;color:#111827">{{ $q->title }}</a>
                                @unless ($q->is_published)<span class="pill late ml-1">{{ __('ព្រាង') }}</span>@endunless
                                <div class="lms-muted" style="font-size:12px">{{ $q->title_kh }}</div>
                            </td>
                            <td><span class="lms-code">{{ $q->course?->course_code }}</span></td>
                            <td class="lms-muted" style="font-size:12px;white-space:nowrap">
                                <i class="fas fa-list-ol"></i> {{ $q->questions_count }} {{ __('សំណួរ') }}<br>
                                <i class="fas fa-stopwatch"></i> {{ $q->time_limit_minutes }} {{ __('នាទី · ជាប់ ≥') }} {{ $q->pass_percent }}%
                            </td>
                            <td data-order="{{ $took }}">
                                <div class="lms-metric">
                                    <div class="top">{{ $r['students'] }}/{{ $r['enrolled'] }} <small>{{ $r['attempts'] }} {{ __('ដង') }}</small></div>
                                    <div class="lms-bar {{ $took < 50 ? 'warn' : '' }}"><span style="width: {{ $took }}%"></span></div>
                                </div>
                            </td>
                            <td data-order="{{ $r['avg'] ?? -1 }}">
                                @if ($r['avg'] !== null)
                                    <span class="grade-badge {{ $r['avg'] >= 85 ? 'grade-A' : ($r['avg'] >= 70 ? 'grade-B' : ($r['avg'] >= 50 ? 'grade-C' : 'grade-F')) }}" style="width:auto;padding:0 10px;height:34px">{{ $r['avg'] }}%</span>
                                @else
                                    <span class="lms-muted">—</span>
                                @endif
                            </td>
                            <td data-order="{{ $passPct ?? -1 }}">{!! $passPct !== null ? '<b>'.$r['passed'].'</b> <span class="lms-muted">('.$passPct.'%)</span>' : '<span class="lms-muted">—</span>' !!}</td>
                            <td>
                                <div class="d-flex" style="gap:6px">
                                    <a href="{{ route('exams.show', $q) }}" class="btn-lms-soft"><i class="fas fa-eye text-success"></i> {{ __('លម្អិត') }}</a>
                                    @perm('quizzes.delete')
                                        @if (auth()->user()->hasRole(['super-admin', 'admin']) || $q->created_by === auth()->id())
                                            <form method="POST" action="{{ route('exams.destroy', $q) }}" onsubmit="return confirm(@js(__('លុបតេស្ត «:title» និងលទ្ធផលទាំងអស់?', ['title' => $q->title])))">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn-lms-soft" aria-label="{{ __('លុប') }}" title="{{ __('លុប') }}"><i class="fas fa-trash text-danger"></i></button>
                                            </form>
                                        @endif
                                    @endperm
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
