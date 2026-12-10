@extends('layouts.master')

@section('title', 'ព័ត៌មាននិស្សិត | LMS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .sd-pane { display: none; }
        .sd-pane.is-active { display: block; }
        .sd-tabs { display: flex; flex-wrap: wrap; margin: 4px 0 16px; max-width: 100%; }
        .sd-tabs a { white-space: nowrap; }
        .sd-tabs .n { min-width: 22px; padding: 0 7px; border-radius: 99px; background: #e2e8f0; color: #475569; font-size: 11px; text-align: center; }
        .sd-tabs a.active .n { background: #d6ecf8; color: #045280; }
        .sd-profile { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .sd-profile .lms-avatar { width: 64px; height: 64px; font-size: 26px; }
        .sd-profile h2 { margin: 0; font-size: 22px; font-weight: 700; color: #0f172a; }
        .sd-profile .latin { color: #64748b; }
        .sd-profile .actions { margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap; }
        .sd-dl { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 14px 24px; margin: 0; }
        .sd-dl dt { font-size: 12.5px; font-weight: 500; color: #64748b; margin-bottom: 2px; }
        .sd-dl dd { margin: 0; font-weight: 600; color: #0f172a; word-break: break-word; }
        .sd-dl dd.na { color: #94a3b8; font-weight: 500; font-style: italic; }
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
    $statusLabel = ['studying' => 'កំពុងសិក្សា (Studying)', 'completed' => 'បានបញ្ចប់ (Completed)', 'dropped' => 'បោះបង់ (Dropped)'];
    $badge = fn ($s) => '<span class="sd-badge '.e($s).'">'.e($statusLabel[$s] ?? \Illuminate\Support\Str::headline((string) $s)).'</span>';
    $pct = fn ($v) => $v === null ? '<span class="lms-muted">—</span>' : '<span class="sd-pct">'.$v.'%</span>';
    $notRecorded = 'មិនទាន់មានកំណត់ត្រា (Not recorded yet)';
    $current = $record['current'];
    $name = $student->khmer_name ?: $student->latin_name ?: $student->student_code;
@endphp

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-user-graduate', 'title' => 'ព័ត៌មាននិស្សិត', 'subtitle' => $student->student_code.' · '.$name,
        'crumbs' => ['និស្សិត' => route('students.index'), $student->student_code => null]])

    @if ($student->archived_at)
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between" role="status" style="border-radius:14px;gap:10px">
            <div>
                <i class="fas fa-archive mr-1"></i>
                <b>និស្សិតនេះស្ថិតក្នុងបណ្ណសារ</b> តាំងពី {{ $student->archived_at->format('d/m/Y') }}{{ $student->archivedBy ? ' ដោយ '.$student->archivedBy->name : '' }}។
                ប្រវត្តិសិក្សាទាំងអស់នៅដដែល ប៉ុន្តែគណនីចូលប្រើត្រូវបានបិទ។
                <span class="lms-muted">(Archived — all academic history is kept; the login is closed.)</span>
            </div>
            @perm('students.delete')
                <form method="POST" action="{{ route('students.restore', $student) }}" onsubmit="return confirm('ស្ដារនិស្សិតនេះវិញ? (Restore this student?)')">
                    @csrf
                    <button type="submit" class="btn-lms"><i class="fas fa-undo"></i> ស្ដារវិញ (Restore)</button>
                </form>
            @endperm
        </div>
    @endif

    {{-- Identity --}}
    <div class="lms-card">
        <div class="lms-card-body">
            <div class="sd-profile">
                <span class="lms-avatar">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
                <div>
                    <h2>{{ $student->khmer_name ?: '-' }}</h2>
                    <div class="latin">{{ $student->latin_name ?: '-' }}</div>
                    <div class="mt-1"><span class="lms-code">{{ $student->student_code }}</span> {!! $badge($student->status === 'active' ? 'active' : 'inactive') !!}</div>
                </div>
                <div class="actions">
                    <a href="{{ route('students.index') }}" class="lms-chip"><i class="fas fa-arrow-left"></i> ត្រឡប់ (Back)</a>
                    @if ($canPrint)
                        <a href="{{ route('students.transcript', $student) }}" class="lms-chip" target="_blank" rel="noopener"><i class="fas fa-scroll"></i> ប្រតិបត្តិពិន្ទុ (Academic Transcript)</a>
                        <a href="{{ route('students.transcript', [$student, 'print' => 1]) }}" class="btn-lms" target="_blank" rel="noopener"><i class="fas fa-print"></i> បោះពុម្ព (Print Transcript)</a>
                    @endif
                    @perm('students.update')
                        <a href="{{ route('students.edit', $student) }}" class="lms-chip"><i class="fas fa-edit"></i> កែសម្រួល (Edit)</a>
                    @endperm
                </div>
            </div>
        </div>
    </div>

    @if ($scoped)
        <div class="sd-note"><i class="fas fa-info-circle mt-1"></i>
            <div>បង្ហាញតែកំណត់ត្រាពីវគ្គសិក្សារបស់អ្នកប៉ុណ្ណោះ។ <span class="lms-muted">Showing only records from your own courses. Enrollment changes are made by the registrar.</span></div>
        </div>
    @endif

    <div class="lms-stats">
        <div class="lms-stat info"><span class="ico"><i class="fas fa-book"></i></span><div class="label">វគ្គសិក្សា (Courses)</div><div class="value">{{ $record['stats']['courses'] }}</div></div>
        <div class="lms-stat ok"><span class="ico"><i class="fas fa-book-reader"></i></span><div class="label">កំពុងសិក្សា (Studying)</div><div class="value">{{ $record['stats']['studying'] }}</div></div>
        <div class="lms-stat mute"><span class="ico"><i class="fas fa-flag-checkered"></i></span><div class="label">បានបញ្ចប់ (Completed)</div><div class="value">{{ $record['stats']['completed'] }}</div></div>
        <div class="lms-stat warn"><span class="ico"><i class="fas fa-calendar-alt"></i></span><div class="label">ឆ្នាំសិក្សា (Academic years)</div><div class="value">{{ $record['stats']['years'] }}</div></div>
        <div class="lms-stat hero"><span class="ico"><i class="fas fa-clipboard-check"></i></span><div class="label">វត្តមាន (Attendance)</div><div class="value">{{ $record['stats']['attendance'] ?? '—' }}<small>{{ $record['stats']['attendance'] !== null ? '%' : '' }}</small></div></div>
    </div>

    <nav class="lms-tabs sd-tabs" role="tablist" aria-label="Student details">
        <a href="#overview" class="active" role="tab" data-pane="overview"><i class="fas fa-id-card"></i> ទិដ្ឋភាពទូទៅ (Overview)</a>
        <a href="#courses" role="tab" data-pane="courses"><i class="fas fa-book"></i> វគ្គសិក្សា (Enrolled Courses) <span class="n">{{ $record['enrollments']->where('status', 'studying')->count() }}</span></a>
        <a href="#history" role="tab" data-pane="history"><i class="fas fa-route"></i> ប្រវត្តិសិក្សា (Academic History) <span class="n">{{ $record['years']->count() }}</span></a>
        <a href="#enrollments" role="tab" data-pane="enrollments"><i class="fas fa-history"></i> ប្រវត្តិចុះឈ្មោះ (Enrollment History) <span class="n">{{ $record['enrollments']->count() }}</span></a>
        <a href="#grades" role="tab" data-pane="grades"><i class="fas fa-star-half-alt"></i> ពិន្ទុ និងលទ្ធផល (Grades & Results)</a>
    </nav>

    {{-- ============ Overview ============ --}}
    <section class="sd-pane is-active" id="pane-overview" role="tabpanel">
        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-user text-primary mr-1"></i> ព័ត៌មានផ្ទាល់ខ្លួន (Personal information)</h3></div>
            <div class="lms-card-body">
                <dl class="sd-dl">
                    <div><dt>អត្តលេខនិស្សិត (Student ID)</dt><dd>{{ $student->student_code }}</dd></div>
                    <div><dt>ឈ្មោះ (Khmer name)</dt><dd>{{ $student->khmer_name ?: '-' }}</dd></div>
                    <div><dt>ឈ្មោះឡាតាំង (Latin name)</dt><dd>{{ $student->latin_name ?: '-' }}</dd></div>
                    <div><dt>ភេទ (Gender)</dt><dd>{{ $student->gender ?: '-' }}</dd></div>
                    <div><dt>អ៊ីមែល (Email)</dt><dd>{{ $student->email ?: '-' }}</dd></div>
                    @if ($canSeePersonal)
                        <div><dt>ថ្ងៃខែឆ្នាំកំណើត (Date of birth)</dt><dd>{{ $student->date_of_birth ? \Carbon\Carbon::parse($student->date_of_birth)->format('d/m/Y') : '-' }}</dd></div>
                        <div><dt>លេខទូរស័ព្ទ (Phone)</dt><dd>{{ $student->phone ?: '-' }}</dd></div>
                        <div><dt>អាសយដ្ឋាន (Address)</dt><dd>{{ $student->address ?: '-' }}</dd></div>
                    @endif
                    <div><dt>គណនីចូលប្រើ (Portal account)</dt><dd class="{{ $record['user'] ? '' : 'na' }}">{{ $record['user'] ? 'មាន (Linked)' : 'មិនមាន (No account)' }}</dd></div>
                </dl>
            </div>
        </div>

        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-university text-primary mr-1"></i> ស្ថានភាពសិក្សាបច្ចុប្បន្ន (Current academic status)</h3></div>
            <div class="lms-card-body">
                <dl class="sd-dl">
                    <div><dt>កម្មវិធីសិក្សា (Program)</dt><dd class="{{ $student->program ? '' : 'na' }}">{{ $student->program?->department_name ?? $notRecorded }}</dd></div>
                    <div><dt>មហាវិទ្យាល័យ (Faculty)</dt><dd class="{{ $current['faculty'] ? '' : 'na' }}">{{ $current['faculty']->faculty_name ?? $notRecorded }}</dd></div>
                    <div><dt>ដេប៉ាតឺម៉ង់ (Department)</dt><dd class="{{ $current['department'] ? '' : 'na' }}">{{ $current['department']->department_name ?? $notRecorded }}</dd></div>
                    <div><dt>ឆ្នាំសិក្សា (Academic year)</dt><dd class="{{ $current['academic_year'] ? '' : 'na' }}">{{ $current['academic_year']->year_name ?? $notRecorded }}</dd></div>
                    <div><dt>ឆមាស (Semester)</dt><dd class="{{ $current['semester'] ? '' : 'na' }}">{{ $current['semester'] ?? $notRecorded }}</dd></div>
                    <div><dt>កម្រិតឆ្នាំ (Year level)</dt><dd class="{{ $student->year_level ? '' : 'na' }}">{{ \App\Models\Student::YEAR_LEVELS[$student->year_level] ?? $notRecorded }}</dd></div>
                    <div><dt>ឆ្នាំចូលរៀន (Admission year)</dt><dd class="{{ $student->admissionYear ? '' : 'na' }}">{{ $student->admissionYear?->year_name ?? $notRecorded }}</dd></div>
                    <div><dt>ស្ថានភាពចុះឈ្មោះ (Enrollment status)</dt><dd>
                        @if ($current['enrollment_status'] === 'studying') {!! $badge('studying') !!}
                        @elseif ($current['enrollment_status'] === 'not_studying') <span class="sd-badge not_studying">មិនមានវគ្គកំពុងសិក្សា (No active course)</span>
                        @else <span class="sd-badge none">មិនទាន់ចុះឈ្មោះ (Not enrolled)</span>
                        @endif
                    </dd></div>
                </dl>
                <p class="lms-muted mb-0 mt-3" style="font-size:12.5px"><i class="fas fa-info-circle"></i>
                    កម្មវិធីសិក្សា កម្រិតឆ្នាំ និងឆ្នាំចូលរៀន កំណត់នៅទម្រង់កែប្រែនិស្សិត។ Program, year level and admission year are set on the student form; academic year and semester come from the latest enrollment.</p>
            </div>
        </div>

        @php $promotions = $student->promotions()->with(['academicYear', 'promoter:id,name'])->latest('created_at')->get(); @endphp
        @if ($promotions->isNotEmpty())
            <div class="lms-card">
                <div class="lms-card-head"><h3><i class="fas fa-level-up-alt text-primary mr-1"></i> ប្រវត្តិដំឡើងឆ្នាំ (Year-level history)</h3></div>
                <div class="table-responsive"><table class="lms-table">
                    <thead><tr><th>ពេល</th><th>ពី → ទៅ</th><th>ឆ្នាំសិក្សា</th><th>ដោយ</th><th>កំណត់សម្គាល់</th></tr></thead>
                    <tbody>
                    @foreach ($promotions as $p)
                        <tr><td>{{ $p->created_at?->format('d/m/Y') }}</td><td>{{ $p->from_level ?? '—' }} → <b>{{ $p->to_level }}</b></td>
                            <td>{{ $p->academicYear?->year_name ?? '—' }}</td><td>{{ $p->promoter?->name ?? '—' }}</td><td class="lms-muted">{{ $p->note }}</td></tr>
                    @endforeach
                    </tbody>
                </table></div>
            </div>
        @endif
    </section>

    {{-- ============ Enrolled courses (current) ============ --}}
    <section class="sd-pane" id="pane-courses" role="tabpanel">
        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-book-reader text-primary mr-1"></i> វគ្គសិក្សាកំពុងសិក្សា (Currently enrolled)</h3></div>
            @if ($record['courses']->filter(fn ($r) => $r['enrollment']->status === 'studying')->isEmpty())
                <div class="lms-empty"><i class="fas fa-book"></i>មិនមានវគ្គសិក្សាកំពុងសិក្សាទេ។ No active course enrollments.</div>
            @else
                <div class="table-responsive">
                    <table class="lms-table">
                        <thead><tr><th>វគ្គសិក្សា (Course)</th><th>ដេប៉ាតឺម៉ង់</th><th>ថ្នាក់ / បន្ទប់ (Class)</th><th>ឆ្នាំ / ឆមាស</th><th>វឌ្ឍនភាព (Progress)</th><th>វត្តមាន</th><th>ចុះឈ្មោះ (Enrolled)</th></tr></thead>
                        <tbody>
                            @foreach ($record['courses']->filter(fn ($r) => $r['enrollment']->status === 'studying') as $r)
                                <tr>
                                    <td><div style="font-weight:700">{{ $r['course']->course_name ?? 'N/A' }}</div><span class="lms-code">{{ $r['course']->course_code ?? '' }}</span></td>
                                    <td>{{ $r['course']?->department?->department_name ?? '—' }}</td>
                                    <td>{!! $r['enrollment']->class_room ? e($r['enrollment']->class_room->room_code).' <span class="lms-muted">'.e($r['enrollment']->class_room->room_name).'</span>' : '<span class="lms-muted">—</span>' !!}</td>
                                    <td>{{ $r['enrollment']->academicYear->year_name ?? '—' }}<div class="lms-muted" style="font-size:12px">{{ $r['enrollment']->semester_name ?? '' }}</div></td>
                                    <td>@if ($r['progress_pct'] !== null)<div class="lms-metric"><div class="top">{{ $r['progress_pct'] }}%</div><div class="lms-bar"><span style="width: {{ $r['progress_pct'] }}%"></span></div></div>@else<span class="lms-muted">—</span>@endif</td>
                                    <td>{!! $pct($r['attendance_pct']) !!}</td>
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
            <div>កំណត់ត្រាឆ្នាំមុនៗត្រូវបានរក្សាទុកដដែល។ <span class="lms-muted">Past years are read-only and kept exactly as recorded.</span></div>
        </div>
        @forelse ($record['years'] as $i => $y)
            <div class="sd-year">
                <div class="sd-year-head">
                    <span class="step">{{ $i + 1 }}</span>
                    <div>
                        <h4>{{ $y['year']->year_name ?? 'មិនបានកំណត់ឆ្នាំសិក្សា (No academic year recorded)' }}</h4>
                        @if ($y['year'])
                            <div class="lms-muted" style="font-size:12.5px">{{ \Carbon\Carbon::parse($y['year']->start_date)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($y['year']->end_date)->format('d/m/Y') }}</div>
                        @endif
                    </div>
                    <span class="ml-auto lms-muted">{{ $y['count'] }} វគ្គ (courses)</span>
                </div>
                @foreach ($y['semesters'] as $sem => $rows)
                    <div class="sd-sem"><i class="fas fa-calendar-week mr-1"></i> {{ $sem !== '' ? $sem : 'មិនបានកំណត់ឆមាស (No semester recorded)' }}</div>
                    <div class="table-responsive">
                        <table class="lms-table">
                            <tbody>
                                @foreach ($rows as $e)
                                    <tr>
                                        <td style="width:45%"><span style="font-weight:600">{{ $e->course->course_name ?? 'N/A' }}</span> <span class="lms-code">{{ $e->course->course_code ?? '' }}</span></td>
                                        <td>{{ $e->class_room->room_code ?? '—' }}</td>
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
            <div class="lms-card"><div class="lms-empty"><i class="fas fa-route"></i>មិនទាន់មានប្រវត្តិសិក្សាទេ។ No academic history yet.</div></div>
        @endforelse
        <p class="lms-muted" style="font-size:12.5px"><i class="fas fa-info-circle"></i> កម្រិតឆ្នាំ (Year 1–4) និងការឡើងថ្នាក់នឹងបង្ហាញនៅពេលមានការចុះឈ្មោះឆ្នាំសិក្សា។ Year levels and promotion decisions will appear here once academic-year registration is recorded.</p>
    </section>

    {{-- ============ Enrollment history (every record, newest first) ============ --}}
    <section class="sd-pane" id="pane-enrollments" role="tabpanel">
        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-history text-primary mr-1"></i> ប្រវត្តិចុះឈ្មោះទាំងអស់ (Complete enrollment history)</h3></div>
            @if ($record['enrollments']->isEmpty())
                <div class="lms-empty"><i class="fas fa-history"></i>មិនទាន់មានការចុះឈ្មោះទេ។ No enrollments recorded.</div>
            @else
                <div class="table-responsive">
                    <table class="lms-table datatable" style="width:100%">
                        <thead><tr><th>កាលបរិច្ឆេទ (Date)</th><th>វគ្គសិក្សា (Course)</th><th>ឆ្នាំសិក្សា</th><th>ឆមាស</th><th>ថ្នាក់ (Class)</th><th>ស្ថានភាព</th><th>កំណត់សម្គាល់ (Note)</th></tr></thead>
                        <tbody>
                            @foreach ($record['enrollments']->sortByDesc('enrollment_date') as $e)
                                <tr>
                                    <td data-order="{{ $e->enrollment_date ? strtotime($e->enrollment_date) : 0 }}">{{ $e->enrollment_date ? \Carbon\Carbon::parse($e->enrollment_date)->format('d/m/Y') : '—' }}</td>
                                    <td><span style="font-weight:600">{{ $e->course->course_name ?? 'N/A' }}</span><div><span class="lms-code">{{ $e->course->course_code ?? '' }}</span></div></td>
                                    <td>{{ $e->academicYear->year_name ?? '—' }}</td>
                                    <td>{{ $e->semester_name ?? '—' }}</td>
                                    <td>{{ $e->class_room->room_code ?? '—' }}</td>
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
        <div class="sd-note"><i class="fas fa-info-circle mt-1"></i>
            <div>ពិន្ទុចុងក្រោយផ្លូវការ (GPA) មិនទាន់មានកំណត់ត្រាទេ — ខាងក្រោមជាលទ្ធផលកិច្ចការ និងតេស្ត។ <span class="lms-muted">Official final grades / GPA are not recorded yet; these are coursework, quiz and attendance results.</span></div>
        </div>

        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-chart-bar text-primary mr-1"></i> លទ្ធផលតាមវគ្គសិក្សា (Results by course)</h3></div>
            @if ($record['courses']->isEmpty())
                <div class="lms-empty"><i class="fas fa-chart-bar"></i>មិនទាន់មានលទ្ធផលទេ។ No results yet.</div>
            @else
                <div class="table-responsive">
                    <table class="lms-table">
                        <thead><tr><th>វគ្គសិក្សា (Course)</th><th>ឆ្នាំ / ឆមាស</th><th>កិច្ចការ (Homework)</th><th>តេស្ត (Quizzes)</th><th>វត្តមាន (Attendance)</th><th>វឌ្ឍនភាព</th><th>ស្ថានភាព</th></tr></thead>
                        <tbody>
                            @foreach ($record['courses'] as $r)
                                <tr>
                                    <td><span style="font-weight:600">{{ $r['course']->course_name ?? 'N/A' }}</span><div><span class="lms-code">{{ $r['course']->course_code ?? '' }}</span></div></td>
                                    <td>{{ $r['enrollment']->academicYear->year_name ?? '—' }}<div class="lms-muted" style="font-size:12px">{{ $r['enrollment']->semester_name ?? '' }}</div></td>
                                    <td>{!! $pct($r['homework_pct']) !!} @if ($r['homework_count'])<span class="lms-muted" style="font-size:12px">({{ $r['homework_count'] }})</span>@endif</td>
                                    <td>{!! $pct($r['quiz_pct']) !!} @if ($r['quiz_count'])<span class="lms-muted" style="font-size:12px">({{ $r['quiz_count'] }})</span>@endif</td>
                                    <td>{!! $pct($r['attendance_pct']) !!} @if ($r['attendance_marked'])<span class="lms-muted" style="font-size:12px">({{ $r['attendance_marked'] }} ថ្ងៃ)</span>@endif</td>
                                    <td>{!! $pct($r['progress_pct']) !!}</td>
                                    <td>{!! $badge($r['enrollment']->status) !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="row">
            <div class="col-lg-6">
                <div class="lms-card">
                    <div class="lms-card-head"><h3><i class="fas fa-tasks text-primary mr-1"></i> កិច្ចការ (Homework)</h3></div>
                    @if ($record['homework']->isEmpty())
                        <div class="lms-empty"><i class="fas fa-tasks"></i>មិនទាន់មានការដាក់កិច្ចការទេ។ No homework submitted.</div>
                    @else
                        <div class="table-responsive">
                            <table class="lms-table">
                                <thead><tr><th>កិច្ចការ</th><th>ពិន្ទុ (Grade)</th><th>ស្ថានភាព</th></tr></thead>
                                <tbody>
                                    @foreach ($record['homework'] as $s)
                                        <tr>
                                            <td><span style="font-weight:600">{{ $s->homework->title ?? '—' }}</span><div class="lms-muted" style="font-size:12px">{{ $s->submitted_at ? \Carbon\Carbon::parse($s->submitted_at)->format('d/m/Y') : '' }}</div></td>
                                            <td class="sd-pct">{{ $s->grade !== null ? $s->grade.' / '.($s->homework->max_points ?? '—') : '—' }}</td>
                                            <td>{{ $s->status === 'graded' ? 'បានដាក់ពិន្ទុ (Graded)' : 'បានដាក់ (Submitted)' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="lms-card">
                    <div class="lms-card-head"><h3><i class="fas fa-question-circle text-primary mr-1"></i> តេស្ត (Quizzes — best attempt)</h3></div>
                    @if ($record['quizzes']->isEmpty())
                        <div class="lms-empty"><i class="fas fa-question-circle"></i>មិនទាន់មានការធ្វើតេស្តទេ។ No quiz attempts.</div>
                    @else
                        <div class="table-responsive">
                            <table class="lms-table">
                                <thead><tr><th>តេស្ត</th><th>ពិន្ទុ</th><th>លទ្ធផល</th></tr></thead>
                                <tbody>
                                    @foreach ($record['quizzes'] as $a)
                                        <tr>
                                            <td><span style="font-weight:600">{{ $a->quiz->title ?? '—' }}</span><div class="lms-muted" style="font-size:12px">{{ $a->attempts }} ដង (attempts)</div></td>
                                            <td class="sd-pct">{{ $a->score }} / {{ $a->total_points }} <span class="lms-muted">({{ (int) $a->percent }}%)</span></td>
                                            <td>{!! $a->passed ? '<span class="sd-badge studying">ជាប់ (Passed)</span>' : '<span class="sd-badge dropped">មិនជាប់ (Not passed)</span>' !!}</td>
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
        $('.sd-tabs a').removeClass('active').attr('aria-selected', 'false')
            .filter('[data-pane="' + name + '"]').addClass('active').attr('aria-selected', 'true');
        $('.sd-pane').removeClass('is-active');
        $('#pane-' + name).addClass('is-active');
        if ($.fn.dataTable) $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    }
    $('.sd-tabs a').on('click', function (e) {
        e.preventDefault();
        history.replaceState(null, '', '#' + $(this).data('pane'));
        show($(this).data('pane'));
    });
    show(location.hash.replace('#', ''));
});
</script>
@endpush
