@extends('layouts.master')

@section('title', __('ព័ត៌មាននិស្សិត | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .sd-pane { display: none; }
        .sd-pane.is-active { display: block; }
        .sd-page { container-type: inline-size; }
        .sd-page .lms-head { margin-bottom: 12px; }
        .sd-page .lms-head .icon, .sd-page .lms-head p:empty { display: none; }
        .sd-page .lms-head h1 { font-size: 20px; }
        .sd-tabs { display: flex; gap: 20px; overflow-x: auto; margin: 8px 0 16px; border-bottom: 1px solid #dbe3ec; }
        .sd-tabs a { display: flex; align-items: center; gap: 7px; padding: 12px 3px; border-bottom: 3px solid transparent; color: #52647b; font-size: 14px; font-weight: 600; }
        .sd-tabs a.active, .sd-tabs a:hover { color: #0568a0; text-decoration: none; }
        .sd-tabs a.active { border-color: currentColor; }
        .sd-page a:focus-visible { outline: 2px solid #0568a0; outline-offset: -2px; }
        .sd-summary { display: grid; grid-template-columns: repeat(5,minmax(0,1fr)); padding: 14px 0; border-top: 1px solid var(--line); margin: 0; }
        .sd-summary > div { padding: 0 16px; text-align: center; }
        .sd-summary > div + div { border-left: 1px solid var(--line); }
        .sd-summary dt { color: #52647b; font-size: 13px; font-weight: 500; }
        .sd-summary dd { margin: 3px 0 0; font-size: 20px; font-weight: 700; color: #12385a; font-variant-numeric: tabular-nums; }
        .sd-results { margin-top: 16px; }
        .sd-overview, .sd-results { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 16px; margin-bottom: 16px; }
        .sd-overview .lms-card + .lms-card { margin: 0; }
        .sd-overview .lms-card-body { padding: 4px 20px 12px; }
        .sd-overview h3 small { font-size: 12px; color: #64748b; }
        .sd-profile .identity { min-width: 0; overflow-wrap: anywhere; }
        .sd-profile .actions a { height: 38px; border-radius: 8px; font-size: 13px; justify-content: center; }
        .sd-profile .actions .btn-lms { box-shadow: none; }
        .sd-profile .latin { font-size: 14px; margin-top: 3px; }
        .sd-dl > div { display: grid; grid-template-columns: 44% minmax(0,1fr); gap: 12px; padding: 11px 0; align-items: baseline; }
        .sd-dl > div + div { border-top: 1px solid #eef2f6; }
        .sd-note { margin-top: 12px; }
        @container (max-width: 940px) {
            .sd-overview, .sd-results { grid-template-columns: minmax(0,1fr); }
            .sd-profile .actions { width: 100%; }
            .sd-summary > div { padding: 0 5px; }
        }
        @container (max-width: 610px) {
            .sd-page .lms-head .breadcrumb { display: none; }
            .sd-profile .actions a { flex: 1 1 40%; }
            .sd-summary { grid-template-columns: repeat(6,minmax(0,1fr)); row-gap: 12px; }
            .sd-summary > div { grid-column: span 2; }
            .sd-summary > div:nth-child(n+4) { grid-column: span 3; }
            .sd-summary > div:nth-child(4) { border-left: 0; }
            .sd-summary dt { font-size: 12px; }
            .sd-summary dd { font-size: 17px; }
            .sd-overview h3 small { display: none; }
            .sd-dl > div { grid-template-columns: 1fr; gap: 2px; }
            .sd-tabs { gap: 14px; }
        }
        .sd-tabs a { white-space: nowrap; }
        .sd-tabs .n { min-width: 22px; padding: 0 7px; border-radius: 99px; background: #e2e8f0; color: #475569; font-size: 11px; text-align: center; }
        .sd-tabs a.active .n { background: #d6ecf8; color: #045280; }
        .sd-profile { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .sd-profile .lms-avatar { width: 64px; height: 64px; font-size: 26px; }
        .sd-profile h2 { margin: 0; font-size: 22px; font-weight: 700; color: #0f172a; }
        .sd-profile .latin { color: #64748b; }
        .sd-profile .actions { margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap; }
        .sd-dl { margin: 0; font-size: 14px; }
        .sd-dl dt { font-size: 12.5px; font-weight: 500; color: #64748b; margin-bottom: 2px; }
        .sd-dl dd { margin: 0; font-weight: 600; color: #0f172a; word-break: break-word; }
        .sd-dl dd.na { color: #64748b; font-weight: 400; }
        .sd-badge { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 99px; font-size: 12px; font-weight: 600; }
        .sd-badge.studying, .sd-badge.active { background: #dcfce7; color: #15803d; }
        .sd-badge.completed { background: #dbeafe; color: #1d4ed8; }
        .sd-badge.dropped, .sd-badge.inactive, .sd-badge.not_studying { background: #f1f5f9; color: #475569; }
        .sd-badge.none { background: #fef3c7; color: #b45309; }
        .sd-note { display: flex; gap: 10px; align-items: flex-start; padding: 12px 14px; border-radius: 10px; background: #eff8ff; border: 1px solid #bae0f7; color: #0c4a6e; font-size: 13.5px; margin-bottom: 16px; }
        .sd-year { border: 1px solid #e5e7eb; border-radius: 12px; margin-bottom: 14px; overflow: hidden; }
        .sd-year-head { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 12px 16px; background: #f8fafc; border-bottom: 1px solid #e5e7eb; }
        .sd-year-head .step { width: 34px; height: 34px; border-radius: 50%; background: #0568a0; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; }
        .sd-year-head h4 { margin: 0; font-size: 16px; font-weight: 700; }
        .sd-sem { padding: 10px 16px 4px; font-size: 13px; font-weight: 700; color: #045280; }
        .sd-pct { font-variant-numeric: tabular-nums; font-weight: 600; }
    </style>
@endpush

@php
    $statusLabel = ['studying' => __('កំពុងសិក្សា (Studying)'), 'completed' => __('បានបញ្ចប់ (Completed)'), 'dropped' => __('បោះបង់ (Dropped)')];
    $badge = fn ($s) => '<span class="sd-badge '.e($s).'">'.e($statusLabel[$s] ?? \Illuminate\Support\Str::headline((string) $s)).'</span>';
    $pct = fn ($v) => $v === null ? '<span class="lms-muted">—</span>' : '<span class="sd-pct">'.$v.'%</span>';
    $notRecorded = '—';
    $current = $record['current'];
    $name = $student->khmer_name ?: $student->latin_name ?: $student->student_code;
@endphp

@section('content')
<div class="lms-page sd-page">
    @include('partials.lms.head', ['icon' => 'fa-user-graduate', 'title' => __('ព័ត៌មាននិស្សិត'), 'subtitle' => '',
        'crumbs' => [__('និស្សិត') => route('students.index'), $student->student_code => null]])

    @if ($student->archived_at)
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between" role="status" style="border-radius:14px;gap:10px">
            <div>
                <i class="fas fa-archive mr-1"></i>
                <b>{{ __('និស្សិតនេះស្ថិតក្នុងបណ្ណសារ') }}</b> {{ __('តាំងពី') }} {{ $student->archived_at->format('d/m/Y') }}{{ $student->archivedBy ? __(' ដោយ ').$student->archivedBy->name : '' }}{{ __('។ ប្រវត្តិសិក្សាទាំងអស់នៅដដែល ប៉ុន្តែគណនីចូលប្រើត្រូវបានបិទ។') }}
                <span class="lms-muted">(Archived — all academic history is kept; the login is closed.)</span>
            </div>
            @perm('students.delete')
                <form method="POST" action="{{ route('students.restore', $student) }}" onsubmit="return confirm(@js(__('ស្ដារនិស្សិតនេះវិញ? (Restore this student?)')))">
                    @csrf
                    <button type="submit" class="btn-lms"><i class="fas fa-undo"></i> {{ __('ស្ដារវិញ (Restore)') }}</button>
                </form>
            @endperm
        </div>
    @endif

    {{-- Identity --}}
    <div class="lms-card">
        <div class="lms-card-body">
            <div class="sd-profile">
                <span class="lms-avatar">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
                <div class="identity">
                    <h2>{{ $name }}</h2>
                    @if ($student->khmer_name && $student->latin_name)<div class="latin">{{ $student->latin_name }}</div>@endif
                    <div class="mt-1"><span class="lms-code">{{ $student->student_code }}</span> {!! $badge($student->status === 'active' ? 'active' : 'inactive') !!}</div>
                </div>
                <div class="actions">
                    <a href="{{ route('students.index') }}" class="btn-lms-soft" title="Back"><i class="fas fa-arrow-left"></i> {{ __('ត្រឡប់') }}</a>
                    @if ($canPrint)
                        <a href="{{ route('students.transcript', $student) }}" class="btn-lms-soft" title="Academic Transcript" target="_blank" rel="noopener"><i class="fas fa-scroll"></i> {{ __('ប្រតិបត្តិពិន្ទុ') }}</a>
                        <a href="{{ route('students.transcript', [$student, 'print' => 1]) }}" class="btn-lms" title="Print Transcript" target="_blank" rel="noopener"><i class="fas fa-print"></i> {{ __('បោះពុម្ព') }}</a>
                    @endif
                    @perm('students.update')
                        <a href="{{ route('students.edit', $student) }}" class="btn-lms-soft" title="Edit"><i class="fas fa-edit"></i> {{ __('កែសម្រួល') }}</a>
                    @endperm
                </div>
            </div>
        </div>
        <dl class="sd-summary">
            <div><dt>{{ __('វគ្គសិក្សាសរុប') }}</dt><dd>{{ $record['stats']['courses'] }}</dd></div>
            <div><dt>{{ __('កំពុងសិក្សា') }}</dt><dd>{{ $record['stats']['studying'] }}</dd></div>
            <div><dt>{{ __('បានបញ្ចប់') }}</dt><dd>{{ $record['stats']['completed'] }}</dd></div>
            <div><dt>{{ __('ឆ្នាំសិក្សា') }}</dt><dd>{{ $record['stats']['years'] }}</dd></div>
        </dl>
    </div>
    @if ($scoped)
        <div class="sd-note"><i class="fas fa-info-circle mt-1"></i>
            <div>{{ __('បង្ហាញតែកំណត់ត្រាពីវគ្គសិក្សារបស់អ្នកប៉ុណ្ណោះ។') }} <span class="lms-muted">Showing only records from your own courses. Enrollment changes are made by the registrar.</span></div>
        </div>
    @endif

    <nav class="sd-tabs" role="tablist" aria-label="Student details">
        <a href="#overview" class="active" role="tab" title="Overview" data-pane="overview">{{ __('ទិដ្ឋភាពទូទៅ') }}</a>
        <a href="#courses" role="tab" title="Enrolled Courses" data-pane="courses">{{ __('វគ្គសិក្សា') }} <span class="n">{{ $record['enrollments']->where('status', 'studying')->count() }}</span></a>
        <a href="#history" role="tab" title="Academic History" data-pane="history">{{ __('ប្រវត្តិសិក្សា') }} <span class="n">{{ $record['years']->count() }}</span></a>
        <a href="#enrollments" role="tab" title="Enrollment History" data-pane="enrollments">{{ __('ប្រវត្តិចុះឈ្មោះ') }} <span class="n">{{ $record['enrollments']->count() }}</span></a>
        <a href="#grades" role="tab" title="Grades & Results" data-pane="grades">{{ __('ពិន្ទុ និងលទ្ធផល') }}</a>
    </nav>

    {{-- ============ Overview ============ --}}
    <section class="sd-pane is-active" id="pane-overview" role="tabpanel">
        <div class="sd-overview">
            <div class="lms-card">
                <div class="lms-card-head"><h3><i class="fas fa-user text-primary mr-1"></i> {{ __('ព័ត៌មានផ្ទាល់ខ្លួន') }} <small class="sub-en">Personal information</small></h3></div>
                <div class="lms-card-body">
                    <dl class="sd-dl">
                        <div><dt>{{ __('ភេទ (Gender)') }}</dt><dd>{{ $student->gender ?: '-' }}</dd></div>
                        <div><dt>{{ __('អ៊ីមែល (Email)') }}</dt><dd>{{ $student->email ?: '-' }}</dd></div>
                        @if ($canSeePersonal)
                            <div><dt>{{ __('ថ្ងៃខែឆ្នាំកំណើត (Date of birth)') }}</dt><dd>{{ $student->date_of_birth ? \Carbon\Carbon::parse($student->date_of_birth)->format('d/m/Y') : '-' }}</dd></div>
                            <div><dt>{{ __('លេខទូរស័ព្ទ (Phone)') }}</dt><dd>{{ $student->phone ?: '-' }}</dd></div>
                            <div><dt>{{ __('អាសយដ្ឋាន (Address)') }}</dt><dd>{{ $student->address ?: '-' }}</dd></div>
                        @endif
                        <div><dt>{{ __('គណនីចូលប្រើ (Portal account)') }}</dt><dd class="{{ $record['user'] ? '' : 'na' }}">{{ $record['user'] ? __('មាន (Linked)') : __('មិនមាន (No account)') }}</dd></div>
                    </dl>
                </div>
            </div>

            <div class="lms-card">
                <div class="lms-card-head"><h3><i class="fas fa-university text-primary mr-1"></i> {{ __('ស្ថានភាពសិក្សាបច្ចុប្បន្ន') }} <small class="sub-en">Current academic status</small></h3></div>
                <div class="lms-card-body">
                    <dl class="sd-dl">
                        <div><dt>{{ __('កម្មវិធីសិក្សា (Program)') }}</dt><dd class="{{ $student->program ? '' : 'na' }}">{{ $student->program?->department_name ?? $notRecorded }}</dd></div>
                        <div><dt>{{ __('មហាវិទ្យាល័យ (Faculty)') }}</dt><dd class="{{ $current['faculty'] ? '' : 'na' }}">{{ $current['faculty']->faculty_name ?? $notRecorded }}</dd></div>
                        <div><dt>{{ __('ដេប៉ាតឺម៉ង់ (Department)') }}</dt><dd class="{{ $current['department'] ? '' : 'na' }}">{{ $current['department']->department_name ?? $notRecorded }}</dd></div>
                        <div><dt>{{ __('ឆ្នាំសិក្សា (Academic year)') }}</dt><dd class="{{ $current['academic_year'] ? '' : 'na' }}">{{ $current['academic_year']->year_name ?? $notRecorded }}</dd></div>
                        <div><dt>{{ __('ឆមាស (Semester)') }}</dt><dd class="{{ $current['semester'] ? '' : 'na' }}">{{ $current['semester'] ?? $notRecorded }}</dd></div>
                        <div><dt>{{ __('កម្រិតឆ្នាំ (Year level)') }}</dt><dd class="{{ $student->year_level ? '' : 'na' }}">{{ __(\App\Models\Student::YEAR_LEVELS[$student->year_level] ?? $notRecorded) }}</dd></div>
                        <div><dt>{{ __('ស្ថានភាពចុះឈ្មោះ (Enrollment status)') }}</dt><dd>
                            @if ($current['enrollment_status'] === 'studying') {!! $badge('studying') !!}
                            @elseif ($current['enrollment_status'] === 'not_studying') <span class="sd-badge not_studying">{{ __('មិនមានវគ្គកំពុងសិក្សា (No active course)') }}</span>
                            @else <span class="sd-badge none">{{ __('មិនទាន់ចុះឈ្មោះ (Not enrolled)') }}</span>
                            @endif
                        </dd></div>
                    </dl>
                </div>
            </div>
        </div>

    </section>

    {{-- ============ Enrolled courses (current) ============ --}}
    <section class="sd-pane" id="pane-courses" role="tabpanel">
        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-book-reader text-primary mr-1"></i> {{ __('វគ្គសិក្សាកំពុងសិក្សា (Currently enrolled)') }}</h3></div>
            @if ($record['courses']->filter(fn ($r) => $r['enrollment']->status === 'studying')->isEmpty())
                <div class="lms-empty"><i class="fas fa-book"></i>{{ __('មិនមានវគ្គសិក្សាកំពុងសិក្សាទេ។ No active course enrollments.') }}</div>
            @else
                <div class="table-responsive">
                    <table class="lms-table">
                        <thead><tr><th>{{ __('វគ្គសិក្សា (Course)') }}</th><th>{{ __('ដេប៉ាតឺម៉ង់') }}</th><th>{{ __('ឆ្នាំ / ឆមាស') }}</th><th>{{ __('វឌ្ឍនភាព (Progress)') }}</th><th>{{ __('ចុះឈ្មោះ (Enrolled)') }}</th></tr></thead>
                        <tbody>
                            @foreach ($record['courses']->filter(fn ($r) => $r['enrollment']->status === 'studying') as $r)
                                <tr>
                                    <td><div style="font-weight:700">{{ $r['course']->course_name ?? 'N/A' }}</div><span class="lms-code">{{ $r['course']->course_code ?? '' }}</span></td>
                                    <td>{{ $r['course']?->department?->department_name ?? '—' }}</td>
                                    <td>{{ $r['enrollment']->academicYear->year_name ?? '—' }}<div class="lms-muted" style="font-size:12px">{{ $r['enrollment']->semester_name ?? '' }}</div></td>
                                    <td>@if ($r['progress_pct'] !== null)<div class="lms-metric"><div class="top">{{ $r['progress_pct'] }}%</div><div class="lms-bar"><span style="width: {{ $r['progress_pct'] }}%"></span></div></div>@else<span class="lms-muted">—</span>@endif</td>
                                    <td class="lms-muted">{{ $r['enrollment']->enrollment_date ? \Carbon\Carbon::parse($r['enrollment']->enrollment_date)->format('d/m/Y') : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    {{-- ============ Academic history (years → semesters → courses) ============ --}}
    <section class="sd-pane" id="pane-history" role="tabpanel">
        <div class="sd-note"><i class="fas fa-lock mt-1"></i>
            <div>{{ __('កំណត់ត្រាឆ្នាំមុនៗត្រូវបានរក្សាទុកដដែល។') }} <span class="lms-muted">Past years are read-only and kept exactly as recorded.</span></div>
        </div>
        @forelse ($record['years'] as $i => $y)
            <div class="sd-year">
                <div class="sd-year-head">
                    <span class="step">{{ $i + 1 }}</span>
                    <div>
                        <h4>{{ $y['year']->year_name ?? __('មិនបានកំណត់ឆ្នាំសិក្សា (No academic year recorded)') }}</h4>
                        @if ($y['year'])
                            <div class="lms-muted" style="font-size:12.5px">{{ \Carbon\Carbon::parse($y['year']->start_date)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($y['year']->end_date)->format('d/m/Y') }}</div>
                        @endif
                    </div>
                    <span class="ml-auto lms-muted">{{ $y['count'] }} {{ __('វគ្គ (courses)') }}</span>
                </div>
                @foreach ($y['semesters'] as $sem => $rows)
                    <div class="sd-sem"><i class="fas fa-calendar-week mr-1"></i> {{ $sem !== '' ? $sem : __('មិនបានកំណត់ឆមាស (No semester recorded)') }}</div>
                    <div class="table-responsive">
                        <table class="lms-table">
                            <tbody>
                                @foreach ($rows as $e)
                                    <tr>
                                        <td style="width:45%"><span style="font-weight:600">{{ $e->course->course_name ?? 'N/A' }}</span> <span class="lms-code">{{ $e->course->course_code ?? '' }}</span></td>
                                        <td>{!! $badge($e->status) !!}</td>
                                        <td class="lms-muted">{{ $e->enrollment_date ? \Carbon\Carbon::parse($e->enrollment_date)->format('d/m/Y') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        @empty
            <div class="lms-card"><div class="lms-empty"><i class="fas fa-route"></i>{{ __('មិនទាន់មានប្រវត្តិសិក្សាទេ។ No academic history yet.') }}</div></div>
        @endforelse
    </section>

    {{-- ============ Enrollment history (every record, newest first) ============ --}}
    <section class="sd-pane" id="pane-enrollments" role="tabpanel">
        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-history text-primary mr-1"></i> {{ __('ប្រវត្តិចុះឈ្មោះទាំងអស់ (Complete enrollment history)') }}</h3></div>
            @if ($record['enrollments']->isEmpty())
                <div class="lms-empty"><i class="fas fa-history"></i>{{ __('មិនទាន់មានការចុះឈ្មោះទេ។ No enrollments recorded.') }}</div>
            @else
                <div class="table-responsive">
                    <table class="lms-table datatable" style="width:100%">
                        <thead><tr><th>{{ __('កាលបរិច្ឆេទ (Date)') }}</th><th>{{ __('វគ្គសិក្សា (Course)') }}</th><th>{{ __('ឆ្នាំសិក្សា') }}</th><th>{{ __('ឆមាស') }}</th><th>{{ __('ស្ថានភាព') }}</th><th>{{ __('កំណត់សម្គាល់ (Note)') }}</th></tr></thead>
                        <tbody>
                            @foreach ($record['enrollments']->sortByDesc('enrollment_date') as $e)
                                <tr>
                                    <td data-order="{{ $e->enrollment_date ? strtotime($e->enrollment_date) : 0 }}">{{ $e->enrollment_date ? \Carbon\Carbon::parse($e->enrollment_date)->format('d/m/Y') : '—' }}</td>
                                    <td><span style="font-weight:600">{{ $e->course->course_name ?? 'N/A' }}</span><div><span class="lms-code">{{ $e->course->course_code ?? '' }}</span></div></td>
                                    <td>{{ $e->academicYear->year_name ?? '—' }}</td>
                                    <td>{{ $e->semester_name ?? '—' }}</td>
                                    <td>{!! $badge($e->status) !!}</td>
                                    <td class="lms-muted" style="max-width:260px">{{ $e->note ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    {{-- ============ Grades & results ============ --}}
    <section class="sd-pane" id="pane-grades" role="tabpanel">

        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-chart-bar text-primary mr-1"></i> {{ __('លទ្ធផលតាមវគ្គសិក្សា (Results by course)') }}</h3></div>
            @if ($record['courses']->isEmpty())
                <div class="lms-empty"><i class="fas fa-chart-bar"></i>{{ __('មិនទាន់មានលទ្ធផលទេ។ No results yet.') }}</div>
            @else
                <div class="table-responsive">
                    <table class="lms-table">
                        <thead><tr><th>{{ __('វគ្គសិក្សា (Course)') }}</th><th>{{ __('ឆ្នាំ / ឆមាស') }}</th><th>{{ __('កិច្ចការ (Homework)') }}</th><th>{{ __('តេស្ត (Quizzes)') }}</th><th>{{ __('វឌ្ឍនភាព') }}</th><th>{{ __('ស្ថានភាព') }}</th></tr></thead>
                        <tbody>
                            @foreach ($record['courses'] as $r)
                                <tr>
                                    <td><span style="font-weight:600">{{ $r['course']->course_name ?? 'N/A' }}</span><div><span class="lms-code">{{ $r['course']->course_code ?? '' }}</span></div></td>
                                    <td>{{ $r['enrollment']->academicYear->year_name ?? '—' }}<div class="lms-muted" style="font-size:12px">{{ $r['enrollment']->semester_name ?? '' }}</div></td>
                                    <td>{!! $pct($r['homework_pct']) !!} @if ($r['homework_count'])<span class="lms-muted" style="font-size:12px">({{ $r['homework_count'] }})</span>@endif</td>
                                    <td>{!! $pct($r['quiz_pct']) !!} @if ($r['quiz_count'])<span class="lms-muted" style="font-size:12px">({{ $r['quiz_count'] }})</span>@endif</td>
                                    <td>{!! $pct($r['progress_pct']) !!}</td>
                                    <td>{!! $badge($r['enrollment']->status) !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="sd-results">
            <div>
                <div class="lms-card">
                    <div class="lms-card-head"><h3><i class="fas fa-tasks text-primary mr-1"></i> {{ __('កិច្ចការ (Homework)') }}</h3></div>
                    @if ($record['homework']->isEmpty())
                        <div class="lms-empty"><i class="fas fa-tasks"></i>{{ __('មិនទាន់មានការដាក់កិច្ចការទេ។ No homework submitted.') }}</div>
                    @else
                        <div class="table-responsive">
                            <table class="lms-table">
                                <thead><tr><th>{{ __('កិច្ចការ') }}</th><th>{{ __('ពិន្ទុ (Grade)') }}</th><th>{{ __('ស្ថានភាព') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($record['homework'] as $s)
                                        <tr>
                                            <td><span style="font-weight:600">{{ $s->homework->title ?? '—' }}</span><div class="lms-muted" style="font-size:12px">{{ $s->submitted_at ? \Carbon\Carbon::parse($s->submitted_at)->format('d/m/Y') : '' }}</div></td>
                                            <td class="sd-pct">{{ $s->grade !== null ? $s->grade.' / '.($s->homework->max_points ?? '—') : '—' }}</td>
                                            <td>{{ $s->status === 'graded' ? __('បានដាក់ពិន្ទុ (Graded)') : __('បានដាក់ (Submitted)') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
            <div>
                <div class="lms-card">
                    <div class="lms-card-head"><h3><i class="fas fa-question-circle text-primary mr-1"></i> {{ __('តេស្ត (Quizzes — best attempt)') }}</h3></div>
                    @if ($record['quizzes']->isEmpty())
                        <div class="lms-empty"><i class="fas fa-question-circle"></i>{{ __('មិនទាន់មានការធ្វើតេស្តទេ។ No quiz attempts.') }}</div>
                    @else
                        <div class="table-responsive">
                            <table class="lms-table">
                                <thead><tr><th>{{ __('តេស្ត') }}</th><th>{{ __('ពិន្ទុ') }}</th><th>{{ __('លទ្ធផល') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($record['quizzes'] as $a)
                                        <tr>
                                            <td><span style="font-weight:600">{{ $a->quiz->title ?? '—' }}</span><div class="lms-muted" style="font-size:12px">{{ $a->attempts }} {{ __('ដង (attempts)') }}</div></td>
                                            <td class="sd-pct">{{ $a->score }} / {{ $a->total_points }} <span class="lms-muted">({{ (int) $a->percent }}%)</span></td>
                                            <td>{!! $a->passed ? __('<span class="sd-badge studying">ជាប់ (Passed)</span>') : __('<span class="sd-badge dropped">មិនជាប់ (Not passed)</span>') !!}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    // Tabs: show one pane at a time; the URL hash keeps the tab on reload / back.
    const panes = ['overview', 'courses', 'history', 'enrollments', 'grades'];
    function show(name) {
        if (!panes.includes(name)) name = 'overview';
        const active = $('.sd-tabs a').removeClass('active').attr({'aria-selected': 'false', tabindex: -1})
            .filter('[data-pane="' + name + '"]').addClass('active').attr({'aria-selected': 'true', tabindex: 0});
        const tabs = active.parent()[0];
        const bounds = active[0].getBoundingClientRect();
        const viewport = tabs.getBoundingClientRect();
        if (bounds.left < viewport.left) tabs.scrollLeft += bounds.left - viewport.left;
        if (bounds.right > viewport.right) tabs.scrollLeft += bounds.right - viewport.right;
        $('.sd-pane').removeClass('is-active');
        $('#pane-' + name).addClass('is-active');
        if ($.fn.dataTable) $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    }
    $('.sd-tabs a').each(function () {
        const name = this.dataset.pane;
        this.id = 'tab-' + name;
        this.setAttribute('aria-controls', 'pane-' + name);
        document.getElementById('pane-' + name).setAttribute('aria-labelledby', this.id);
    }).on('keydown', function (e) {
        const index = panes.indexOf(this.dataset.pane);
        const target = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: panes.length - 1 }[e.key];
        if (target === undefined) return;
        e.preventDefault();
        $('.sd-tabs a').eq(target % panes.length).trigger('click').trigger('focus');
    }).on('click', function (e) {
        e.preventDefault();
        if (location.hash !== this.hash) history.pushState(null, '', this.hash);
        show($(this).data('pane'));
    });
    window.addEventListener('hashchange', () => show(location.hash.slice(1)));
    show(location.hash.slice(1));
});
</script>
@endpush
