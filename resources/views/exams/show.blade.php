@extends('layouts.master')

@section('title', $quiz->title.__(' | តេស្ត'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .q-item { padding: 14px 16px; border: 1px solid #e5e7eb; border-radius: 14px; }
        .q-item + .q-item { margin-top: 10px; }
        .q-opt { display: flex; align-items: center; gap: 8px; padding: 6px 10px; margin-top: 6px; border-radius: 10px; background: #f8fafc; font-size: 14px; }
        .q-opt.correct { background: #d6ecf8; color: #0a3d63; font-weight: 700; }
        .q-opt .letter { width: 24px; height: 24px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; background: #fff; font-size: 12px; font-weight: 800; }
    </style>
@endpush

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-question-circle', 'title' => $quiz->title, 'subtitle' => $quiz->course?->course_code.' · '.$quiz->course?->course_name, 'crumbs' => [__('តេស្ត និងប្រឡង') => route('exams.index'), $quiz->title => null]])

    <div class="lms-stats">
        <div class="lms-stat hero"><span class="ico"><i class="fas fa-users"></i></span><div class="label">{{ __('និស្សិតបានធ្វើ') }}</div><div class="value">{{ $results->count() }}</div></div>
        <div class="lms-stat ok"><span class="ico"><i class="fas fa-trophy"></i></span><div class="label">{{ __('ជាប់ (≥') }} {{ $quiz->pass_percent }}%)</div><div class="value">{{ $results->where('passed', true)->count() }}</div></div>
        <div class="lms-stat info"><span class="ico"><i class="fas fa-chart-line"></i></span><div class="label">{{ __('ពិន្ទុមធ្យម') }}</div><div class="value">{{ $results->count() ? round($results->avg('best')) : '—' }}<small>{{ $results->count() ? '%' : '' }}</small></div></div>
        <div class="lms-stat mute"><span class="ico"><i class="fas fa-stopwatch"></i></span><div class="label">{{ __('សំណួរ · ពេល') }}</div><div class="value">{{ $quiz->questions->count() }}<small> · {{ $quiz->time_limit_minutes }} {{ __('នាទី') }}</small></div></div>
    </div>

    <div class="lms-grid" style="grid-template-columns:minmax(0,1fr) minmax(0,1fr)">
        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-user-graduate text-primary mr-1"></i> {{ __('លទ្ធផលនិស្សិត') }}</h3></div>
            @if ($results->isEmpty())
                <div class="lms-empty"><i class="fas fa-hourglass-half"></i>{{ __('មិនទាន់មាននិស្សិតធ្វើតេស្តនេះទេ។') }}</div>
            @else
                <table class="lms-table">
                    <thead><tr><th>{{ __('និស្សិត') }}</th><th>{{ __('ល្អបំផុត') }}</th><th>{{ __('ដង') }}</th><th>{{ __('ចុងក្រោយ') }}</th></tr></thead>
                    <tbody>
                        @foreach ($results as $r)
                            <tr>
                                <td><div class="lms-person"><span class="lms-avatar">{{ mb_substr($r['name'], 0, 1) }}</span><div style="min-width:0"><div class="kh text-truncate">{{ $r['name'] }}</div><div class="latin text-truncate">{{ $r['email'] }}</div></div></div></td>
                                <td><span class="pill {{ $r['passed'] ? 'on-time' : 'late' }}">{{ $r['best'] }}% · {{ $r['score'] }}</span></td>
                                <td>{{ $r['tries'] }}</td>
                                <td class="lms-muted" style="font-size:12px">{{ \Carbon\Carbon::parse($r['last'])->format('d/m/Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-list-ol text-primary mr-1"></i> {{ __('សំណួរ និងចម្លើយត្រឹមត្រូវ') }}</h3></div>
            <div class="lms-card-body">
                @forelse ($quiz->questions as $i => $question)
                    @php $s = $questionStats[$question->id] ?? ['rate' => null, 'answered' => 0]; @endphp
                    <div class="q-item">
                        <div class="d-flex justify-content-between" style="gap:10px">
                            <div style="font-weight:700">{{ $i + 1 }}. {{ $question->question }}</div>
                            @if ($s['rate'] !== null)
                                <span class="pill {{ $s['rate'] >= 60 ? 'on-time' : 'late' }}" title="{{ $s['answered'] }} {{ __('ចម្លើយ') }}" style="white-space:nowrap">{{ __('ត្រូវ') }} {{ $s['rate'] }}%</span>
                            @endif
                        </div>
                        @foreach ($question->options as $o => $option)
                            <div class="q-opt {{ $o === $question->correct_index ? 'correct' : '' }}">
                                <span class="letter">{{ chr(65 + $o) }}</span> {{ $option }}
                                @if ($o === $question->correct_index)<i class="fas fa-check ml-auto"></i>@endif
                            </div>
                        @endforeach
                        @if ($question->explanation)
                            <div class="lms-muted mt-2" style="font-size:12px"><i class="fas fa-lightbulb"></i> {{ $question->explanation }}</div>
                        @endif
                    </div>
                @empty
                    <div class="lms-empty"><i class="fas fa-question"></i>{{ __('មិនមានសំណួរ។') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
