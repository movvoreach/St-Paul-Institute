@extends('layouts.master')

@section('title', __('វត្តមាន | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
@endpush

@php
    $labels = ['present' => __('មក'), 'late' => __('យឺត'), 'absent' => __('អវត្តមាន'), 'excused' => __('មានច្បាប់')];
    $icons = ['present' => 'fa-check', 'late' => 'fa-clock', 'absent' => 'fa-times', 'excused' => 'fa-file-medical'];
    $day = \Carbon\Carbon::parse($date);
    $isToday = $day->isToday();
@endphp

@section('content')
<div class="lms-page">
    <div class="lms-head">
        <div class="title">
            <span class="icon"><i class="fas fa-clipboard-check"></i></span>
            <div>
                <h1>{{ __('វត្តមាន') }}</h1>
                <p>{{ __('ស្រង់វត្តមាននិស្សិតប្រចាំថ្ងៃ តាមវគ្គសិក្សា (Attendance)') }}</p>
            </div>
        </div>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('ផ្ទាំងគ្រប់គ្រង') }}</a></li>
            <li class="breadcrumb-item active">{{ __('វត្តមាន') }}</li>
        </ol>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius:14px">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" style="border-radius:14px">{{ $errors->first() }}</div>
    @endif

    <!-- Filters -->
    <form method="GET" action="{{ route('attendances.index') }}" class="lms-card lms-filter" id="att-filter">
        <div class="field grow">
            <label for="course_id">{{ __('វគ្គសិក្សា') }}</label>
            <select name="course_id" id="course_id" class="form-control select2bs4" onchange="this.form.submit()">
                @forelse ($courses as $c)
                    <option value="{{ $c->course_id }}" @selected($course && $course->course_id === $c->course_id)>{{ $c->course_code }} — {{ $c->course_name }}</option>
                @empty
                    <option>{{ __('មិនមានវគ្គសិក្សា') }}</option>
                @endforelse
            </select>
        </div>
        <div class="field">
            <label for="date">{{ __('កាលបរិច្ឆេទ') }}</label>
            <div class="lms-day-nav">
                <a class="lms-icon-btn" href="{{ route('attendances.index', ['course_id' => $course?->course_id, 'date' => $day->copy()->subDay()->toDateString()]) }}" title="{{ __('ថ្ងៃមុន') }}"><i class="fas fa-chevron-left"></i></a>
                <input type="date" name="date" id="date" class="form-control" value="{{ $date }}" max="{{ today()->toDateString() }}" onchange="this.form.submit()">
                <a class="lms-icon-btn {{ $isToday ? 'is-disabled' : '' }}" href="{{ route('attendances.index', ['course_id' => $course?->course_id, 'date' => $day->copy()->addDay()->toDateString()]) }}" title="{{ __('ថ្ងៃបន្ទាប់') }}"><i class="fas fa-chevron-right"></i></a>
            </div>
        </div>
        @unless ($isToday)
            <a class="lms-chip" href="{{ route('attendances.index', ['course_id' => $course?->course_id]) }}"><i class="fas fa-calendar-day"></i> {{ __('ថ្ងៃនេះ') }}</a>
        @endunless
    </form>

    @if (! $course)
        <div class="lms-card mt-3"><div class="lms-empty"><i class="fas fa-chalkboard"></i>{{ __('មិនមានវគ្គសិក្សាដែលមាននិស្សិតចុះឈ្មោះ។') }}</div></div>
    @else
        <!-- Stats -->
        <div class="lms-stats mt-3">
            <div class="lms-stat hero"><span class="ico"><i class="fas fa-percentage"></i></span><div class="label">{{ __('អត្រាវត្តមាន') }}</div><div class="value">{{ $counts['rate'] ?? '—' }}<small>{{ $counts['rate'] !== null ? '%' : '' }}</small></div></div>
            <div class="lms-stat ok"><span class="ico"><i class="fas fa-check"></i></span><div class="label">{{ __('មក') }}</div><div class="value">{{ $counts['present'] }}</div></div>
            <div class="lms-stat warn"><span class="ico"><i class="fas fa-clock"></i></span><div class="label">{{ __('យឺត') }}</div><div class="value">{{ $counts['late'] }}</div></div>
            <div class="lms-stat bad"><span class="ico"><i class="fas fa-times"></i></span><div class="label">{{ __('អវត្តមាន') }}</div><div class="value">{{ $counts['absent'] }}</div></div>
            <div class="lms-stat info"><span class="ico"><i class="fas fa-file-medical"></i></span><div class="label">{{ __('មានច្បាប់') }}</div><div class="value">{{ $counts['excused'] }}</div></div>
            <div class="lms-stat mute"><span class="ico"><i class="fas fa-question"></i></span><div class="label">{{ __('មិនទាន់កត់') }}</div><div class="value">{{ $counts['unrecorded'] }}<small> / {{ $counts['total'] }}</small></div></div>
        </div>

        <div class="lms-grid">
            <!-- Roll call -->
            <form method="POST" action="{{ route('attendances.store') }}" class="lms-card" id="att-form">
                @csrf
                <input type="hidden" name="course_id" value="{{ $course->course_id }}">
                <input type="hidden" name="date" value="{{ $date }}">

                <div class="lms-card-head">
                    <h3>
                        <i class="fas fa-users text-primary"></i> {{ $course->course_code }} · {{ $day->format('d/m/Y') }}
                        @if ($isSaved)
                            <span class="pill on-time"><i class="fas fa-cloud"></i> {{ __('បានរក្សាទុក') }}</span>
                        @endif
                    </h3>
                    <div class="d-flex flex-wrap" style="gap:8px">
                        <input type="search" id="att-search" class="form-control lms-search" placeholder="{{ __('ស្វែងរកនិស្សិត...') }}">
                        @if ($canEdit)
                            <button type="button" class="btn-lms-soft" data-mark-all="present"><i class="fas fa-check-double"></i> {{ __('មកទាំងអស់') }}</button>
                        @endif
                    </div>
                </div>

                @unless ($canEdit)
                    <div class="lms-card-body pb-0"><div class="lms-readonly"><i class="fas fa-lock"></i> {{ __('អ្នកអាចមើលបានតែប៉ុណ្ណោះ — វគ្គនេះមិនមែនជាថ្នាក់របស់អ្នកទេ។') }}</div></div>
                @endunless

                @if ($roster->isEmpty())
                    <div class="lms-empty"><i class="fas fa-user-slash"></i>{{ __('មិនមាននិស្សិតក្នុងវគ្គនេះទេ។') }}</div>
                @else
                    <div class="table-responsive">
                        <table class="lms-table">
                            <thead><tr><th style="width:56px">#</th><th>{{ __('និស្សិត') }}</th><th>{{ __('អត្រាវត្តមានរួម') }}</th><th>{{ __('ស្ថានភាពថ្ងៃនេះ') }}</th></tr></thead>
                            <tbody>
                                @foreach ($roster as $i => $s)
                                    <tr class="att-row {{ $s['status'] === 'unrecorded' ? 'is-unrecorded' : '' }}" data-search="{{ mb_strtolower($s['name'].' '.$s['name_kh'].' '.$s['code']) }}">
                                        <td class="lms-muted">{{ $i + 1 }}</td>
                                        <td>
                                            <div class="lms-person">
                                                <span class="lms-avatar">{{ mb_substr($s['name_kh'] ?: $s['name'], 0, 1) }}</span>
                                                <div style="min-width:0">
                                                    <div class="kh text-truncate">{{ $s['name_kh'] ?: $s['name'] }}</div>
                                                    <div class="latin text-truncate">{{ $s['name'] }} · <span class="lms-code">{{ $s['code'] }}</span></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($s['rate'] !== null)
                                                <div class="lms-metric">
                                                    <div class="top">{{ $s['rate'] }}%</div>
                                                    <div class="lms-bar {{ $s['rate'] < 60 ? 'bad' : ($s['rate'] < 80 ? 'warn' : '') }}"><span style="width: {{ $s['rate'] }}%"></span></div>
                                                </div>
                                            @else
                                                <span class="lms-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="att-seg" role="radiogroup" aria-label="{{ $s['name'] }}">
                                                @foreach ($labels as $key => $label)
                                                    <input type="radio" class="{{ $key }}" id="st-{{ $s['id'] }}-{{ $key }}" name="status[{{ $s['id'] }}]" value="{{ $key }}" @checked($s['status'] === $key) @disabled(! $canEdit)>
                                                    <label for="st-{{ $s['id'] }}-{{ $key }}"><i class="fas {{ $icons[$key] }}"></i> {{ $label }}</label>
                                                @endforeach
                                                @if ($s['status'] === 'unrecorded')
                                                    <input type="hidden" name="status[{{ $s['id'] }}]" value="unrecorded" class="unrecorded-default">
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($canEdit)
                        <div class="lms-savebar">
                            <div class="live" id="att-live" aria-live="polite"></div>
                            <button type="submit" class="btn-lms"><i class="fas fa-save"></i> {{ __('រក្សាទុកវត្តមាន') }}</button>
                        </div>
                    @endif
                @endif
            </form>

            <!-- Recent days -->
            <div class="lms-card">
                <div class="lms-card-head"><h3><i class="fas fa-history text-primary mr-1"></i> {{ __('ថ្ងៃថ្មីៗ') }}</h3></div>
                <div class="lms-card-body lms-history" style="padding:10px">
                    @forelse ($history as $h)
                        @php $d = \Carbon\Carbon::parse($h['day']); @endphp
                        <a href="{{ route('attendances.index', ['course_id' => $course->course_id, 'date' => $h['day']]) }}" class="{{ $h['day'] === $date ? 'active' : '' }}">
                            <span class="date"><b>{{ $d->format('d') }}</b><span>{{ $d->format('M') }}</span></span>
                            <span style="flex:1;min-width:0">
                                <span class="d-flex justify-content-between" style="font-size:13px;font-weight:600"><span>{{ $d->format('D') }}</span><span>{{ $h['rate'] }}%</span></span>
                                <span class="lms-bar {{ $h['rate'] < 60 ? 'bad' : ($h['rate'] < 80 ? 'warn' : '') }}" style="display:block;margin-top:5px"><span style="width: {{ $h['rate'] }}%"></span></span>
                                <span class="lms-muted" style="font-size:11px">{{ __('មក') }} {{ $h['present'] }} · {{ __('យឺត') }} {{ $h['late'] }} · {{ __('អវត្តមាន') }} {{ $h['absent'] }}</span>
                            </span>
                        </a>
                    @empty
                        <div class="lms-empty" style="padding:20px"><i class="fas fa-calendar"></i>{{ __('មិនទាន់មានកំណត់ត្រា។') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('att-form');
    if (!form) return;
    const labels = { present: @js(__('មក')), late: @js(__('យឺត')), absent: @js(__('អវត្តមាន')), excused: @js(__('មានច្បាប់')) };
    const cls = { present: 'p', late: 'l', absent: 'a', excused: 'e' };

    // Live counts in the save bar.
    const live = document.getElementById('att-live');
    const update = () => {
        if (!live) return;
        const counts = { present: 0, late: 0, absent: 0, excused: 0 };
        let none = 0;
        form.querySelectorAll('tr.att-row').forEach(row => {
            const checked = row.querySelector('input[type=radio]:checked');
            checked ? counts[checked.value]++ : none++;
            row.classList.toggle('is-unrecorded', !checked);
        });
        live.innerHTML = Object.keys(labels).map(k => `<span class="${cls[k]}">${labels[k]} ${counts[k]}</span>`).join('') + (none ? `<span>{{ __('មិនទាន់កត់') }} ${none}</span>` : '');
    };

    // A radio choice replaces the "unrecorded" hidden default for that student.
    form.addEventListener('change', e => {
        if (e.target.type === 'radio') e.target.closest('.att-seg')?.querySelector('.unrecorded-default')?.remove()
        update();
    });

    document.querySelector('[data-mark-all]')?.addEventListener('click', () => {
        form.querySelectorAll('tr.att-row:not(.is-hidden) input.present:not(:disabled)').forEach(r => { r.checked = true; r.closest('.att-seg')?.querySelector('.unrecorded-default')?.remove() });
        update();
    });

    document.getElementById('att-search')?.addEventListener('input', e => {
        const q = e.target.value.trim().toLowerCase();
        form.querySelectorAll('tr.att-row').forEach(row => row.classList.toggle('is-hidden', q && !row.dataset.search.includes(q)));
    });

    // Warn before leaving with unsaved changes.
    let dirty = false;
    form.addEventListener('change', () => { dirty = true });
    form.addEventListener('submit', () => { dirty = false; form.querySelector('button[type=submit]').disabled = true });
    window.addEventListener('beforeunload', e => { if (dirty && !window.__skipUnsavedGuard) { e.preventDefault(); e.returnValue = '' } });

    update();
})();
</script>
@endpush
