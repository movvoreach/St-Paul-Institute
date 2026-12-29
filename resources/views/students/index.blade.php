@extends('layouts.master')

@section('title', __('និស្សិត | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<style>
    .student-list .student-actions { display: inline-flex; gap: .4rem; }
    .student-list .student-actions form { margin: 0; }
    .student-list .student-actions .btn-lms-soft { width: 38px; padding: 0; justify-content: center; }
    .student-list .student-status { display: inline-block; padding: .2rem .65rem; border-radius: 1rem; font-size: .85rem; font-weight: 600; background: #edf1f5; color: #526173; }
    .student-list .student-status.is-active { color: #156641; background: #dcfce7; }
    .student-list .table :is(th,td) { vertical-align: middle; white-space: nowrap; }
    .student-list .table-responsive { margin: 0; }
    .student-list .table thead th { background: #f8fafc; }
    .student-list .lms-empty .btn-lms-soft { margin-top: .5rem; }

    /* ---------- Filter panel ---------- */
    .stu-filter { padding: 16px 20px; margin-bottom: 1rem; }
    .stu-filter .search-row { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; }
    .stu-filter #f_q { flex: 1 1 280px; min-width: 0; height: 42px; }
    .stu-filter .search-row .btn-lms-soft { height: 42px; }
    .stu-filter #toggleFilters[aria-expanded="true"] { background: #eef8ff; border-color: #91c6e5; }
    .stu-filter .grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(min(100%,190px),1fr)); gap: 14px; margin-top: 16px; }
    .stu-filter .grid[hidden] { display: none; }
    .stu-filter label { display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 6px; }
    .stu-filter .filter-summary { display: flex; }
    .stu-filter .chips { display: flex; flex-wrap: wrap; gap: 6px; margin-right: auto; }
    .stu-filter .chip { padding: 3px 10px; border-radius: 99px; background: #eff8ff; color: #045280; font-size: 12px; font-weight: 600; }
    @media (max-width: 640px) {
        .stu-filter #f_q { flex-basis: 100%; }
        .stu-filter .search-row :is(.btn-lms, .btn-lms-soft) { flex: 1 0 auto; justify-content: center; }
        .stu-bulk#bulkBar { position: static; }
        .stu-bulk .count { flex-wrap: wrap; }
    }

    /* ---------- Bulk toolbar ---------- */
    .stu-bulk { font-size: 14px; position: sticky; top: 8px; z-index: 20; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 10px 14px; margin-bottom: 14px; border-radius: 12px; background: #fff; border: 1px solid #e5e7eb; box-shadow: 0 10px 24px -18px rgba(15,23,42,.45); }
    .stu-bulk.has-selection { border-color: #bae0f7; background: #f7fbff; }
    .stu-bulk .count { display: inline-flex; align-items: center; gap: 8px; font-weight: 700; color: #0f172a; margin-right: auto; }
    .stu-bulk .count .n { min-width: 28px; height: 28px; padding: 0 8px; border-radius: 99px; background: #0568a0; color: #fff; display: inline-flex; align-items: center; justify-content: center; }
    .stu-bulk .count small { font-weight: 500; color: #64748b; }
    .stu-bulk .btn { font-size: 14px; white-space: normal; min-height: 38px; border-radius: 8px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }
    .btn-transcript { background: #1b2a6b; border-color: #1b2a6b; color: #fff; }
    .btn-transcript:hover { background: #24378a; color: #fff; }
    .stu-bulk:not(.has-selection):not(.has-course),
    .stu-bulk:not(.has-selection) #btnClearSel,
    .stu-bulk:not(.has-selection) #btnPrintSelected,
    .stu-bulk #btnPrintCourse:disabled { display: none; }
    .stu-bulk .btn:disabled { opacity: .5; cursor: not-allowed; }

    /* ---------- Checkboxes ---------- */
    .stu-check { width: 18px; height: 18px; accent-color: #0568a0; cursor: pointer; vertical-align: middle; }
    .students-table tr.is-selected td { background: #f0f8ff; }
    .students-table td.check-cell, .students-table th.check-cell { width: 44px; text-align: center; }

    .stu-pagination { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 20px; border-top: 1px solid #eef0f3; }
    .stu-pagination .summary { color: #64748b; font-size: 13px; }
    .stu-pagination .pagination { margin: 0; }
    .stu-loading { display: none; align-items: center; gap: 8px; color: #64748b; font-size: 13px; }
    .stu-loading.show { display: inline-flex; }
</style>
@endpush

@section('content')
<div class="lms-page student-list">
    @include('partials.lms.head', [
        'icon' => 'fa-user-graduate',
        'title' => __('និស្សិត'),
        'subtitle' => __('គ្រប់គ្រងបញ្ជីនិស្សិត (Students)'),
    ])
    <div class="lms-stats">
        <div class="lms-stat info">
            <span class="ico"><i class="fas fa-user-graduate" aria-hidden="true"></i></span>
            <div class="label">{{ __('និស្សិតទាំងអស់') }}</div><div class="value">{{ $stats['total'] }}</div>
        </div>
        <div class="lms-stat ok">
            <span class="ico"><i class="fas fa-check-circle" aria-hidden="true"></i></span>
            <div class="label">{{ __('សកម្ម') }}</div><div class="value">{{ $stats['active'] }}</div>
        </div>
        <div class="lms-stat warn">
            <span class="ico"><i class="fas fa-pause-circle" aria-hidden="true"></i></span>
            <div class="label">{{ __('ផ្អាក') }}</div><div class="value">{{ $stats['total'] - $stats['active'] }}</div>
        </div>
        <div class="lms-stat mute">
            <span class="ico"><i class="fas fa-archive" aria-hidden="true"></i></span>
            <div class="label">{{ __('បណ្ណសារ') }}</div><div class="value">{{ $stats['archived'] }}</div>
        </div>
    </div>

@php
    $f = $filters;
    $labelFor = function ($key, $value) use ($options) {
        return match ($key) {
            'academic_year_id' => optional($options['years']->firstWhere('academic_year_id', (int) $value))->year_name,
            'semester_id' => optional($options['semesters']->firstWhere('semester_id', (int) $value))->semester_name,
            'faculty_id' => optional($options['faculties']->firstWhere('faculty_id', (int) $value))->faculty_name,
            'department_id' => optional($options['departments']->firstWhere('department_id', (int) $value))->department_name,
            'course_id' => optional($options['courses']->firstWhere('course_id', (int) $value))->course_code,
            'status' => $value,
            'q' => '"'.$value.'"',
            default => $value,
        };
    };
    $selectedCourse = isset($f['course_id']) ? $options['courses']->firstWhere('course_id', (int) $f['course_id']) : null;
@endphp

{{-- ================= Filters ================= --}}
<form method="GET" action="{{ route('students.index') }}" class="lms-card stu-filter" id="filterForm" aria-label="Filter students">
    @if ($selectedCourse)
        <div class="d-flex align-items-center flex-wrap mb-3">
            <strong class="mr-auto">{{ $selectedCourse->course_code }} · {{ $selectedCourse->course_name }}</strong>
            @perm('courses.view')
                <a href="{{ route('courses.index') }}" class="btn btn-sm btn-link">
                    <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> {{ __('ត្រឡប់ទៅវគ្គសិក្សា') }}
                </a>
            @endperm
        </div>
    @endif
    <div class="search-row">
        <input type="search" name="q" id="f_q" class="form-control" value="{{ $f['q'] ?? '' }}" aria-label="{{ __('ស្វែងរក (Search)') }}" placeholder="{{ __('ឈ្មោះ ឬ កូដនិស្សិត · Student name or ID') }}" maxlength="100">
        <button type="button" class="btn-lms-soft" id="toggleFilters" aria-controls="studentFilters" aria-expanded="false">
            <i class="fas fa-sliders-h" aria-hidden="true"></i> {{ __('តម្រង') }} <i class="fas fa-chevron-down" aria-hidden="true"></i>
        </button>
        <button type="submit" class="btn-lms"><i class="fas fa-search" aria-hidden="true"></i> {{ __('ស្វែងរក') }}</button>
        <span class="stu-loading" id="filterLoading"><i class="fas fa-spinner fa-spin"></i> {{ __('កំពុងស្វែងរក…') }}</span>
    </div>
    <div class="grid" id="studentFilters" hidden>
        <div>
            <label for="f_year">{{ __('ឆ្នាំសិក្សា (Academic year)') }}</label>
            <select name="academic_year_id" id="f_year" class="form-control">
                <option value="">— {{ __('ទាំងអស់ (All)') }} —</option>
                @foreach ($options['years'] as $y)
                    <option value="{{ $y->academic_year_id }}" @selected(($f['academic_year_id'] ?? null) == $y->academic_year_id)>{{ $y->year_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f_sem">{{ __('ឆមាស (Semester)') }}</label>
            <select name="semester_id" id="f_sem" class="form-control">
                <option value="">— {{ __('ទាំងអស់ (All)') }} —</option>
                @foreach ($options['semesters'] as $s)
                    <option value="{{ $s->semester_id }}" data-year="{{ $s->academic_year_id }}" @selected(($f['semester_id'] ?? null) == $s->semester_id)>{{ $s->semester_name }}{{ $s->year_name ? ' · '.$s->year_name : '' }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f_fac">{{ __('មហាវិទ្យាល័យ (Faculty)') }}</label>
            <select name="faculty_id" id="f_fac" class="form-control">
                <option value="">— {{ __('ទាំងអស់ (All)') }} —</option>
                @foreach ($options['faculties'] as $fa)
                    <option value="{{ $fa->faculty_id }}" @selected(($f['faculty_id'] ?? null) == $fa->faculty_id)>{{ $fa->faculty_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f_dep">{{ __('ដេប៉ាតឺម៉ង់ (Department)') }}</label>
            <select name="department_id" id="f_dep" class="form-control">
                <option value="">— {{ __('ទាំងអស់ (All)') }} —</option>
                @foreach ($options['departments'] as $d)
                    <option value="{{ $d->department_id }}" data-faculty="{{ $d->faculty_id }}" @selected(($f['department_id'] ?? null) == $d->department_id)>{{ $d->department_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f_course">{{ __('វគ្គសិក្សា (Course)') }}</label>
            <select name="course_id" id="f_course" class="form-control">
                <option value="">— {{ __('ទាំងអស់ (All)') }} —</option>
                @foreach ($options['courses'] as $c)
                    <option value="{{ $c->course_id }}" @selected(($f['course_id'] ?? null) == $c->course_id)>{{ $c->course_code }} — {{ $c->course_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f_status">{{ __('ស្ថានភាព (Status)') }}</label>
            <select name="status" id="f_status" class="form-control">
                <option value="">— {{ __('ទាំងអស់ (All)') }} —</option>
                @foreach ($options['statuses'] as $st)
                    <option value="{{ $st }}" @selected(($f['status'] ?? null) === $st)>{{ ['active' => __('សកម្ម (Active)'), 'inactive' => __('ផ្អាក (Inactive)'), 'archived' => __('បណ្ណសារ (Archived)')][$st] ?? \Illuminate\Support\Str::headline($st) }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="filter-summary align-items-center flex-wrap mt-3 {{ empty($f) ? 'd-none' : '' }}" id="filterSummary">
        <div class="chips" aria-live="polite">
            @foreach ($f as $key => $value)
                <span class="chip">{{ $labelFor($key, $value) }}</span>
            @endforeach
        </div>
        <a href="{{ route('students.index') }}" class="btn btn-sm btn-link" id="btnReset"><i class="fas fa-undo"></i> {{ __('កំណត់ឡើងវិញ (Reset)') }}</a>
    </div>
</form>

{{-- ================= Bulk toolbar (transcript printers only) ================= --}}
@if ($canPrint)
    <div class="stu-bulk {{ $selectedCourse ? 'has-course' : '' }}" id="bulkBar" role="region" aria-label="Selected students">
        <span class="count" aria-live="polite"><span class="n" id="selCount">0</span> {{ __('បានជ្រើស (selected)') }} <small id="selHint"></small></span>

        <button type="button" class="btn btn-light" id="btnClearSel" disabled><i class="fas fa-times"></i> {{ __('សម្អាត (Clear)') }}</button>
        <button type="button" class="btn btn-transcript" id="btnPrintSelected" disabled><i class="fas fa-print"></i> {{ __('បោះពុម្ពប្រតិបត្តិពិន្ទុដែលបានជ្រើស (Print Selected Transcripts)') }}</button>
        <button type="button" class="btn btn-outline-primary" id="btnPrintCourse" @disabled(! $selectedCourse)
            title="{{ $selectedCourse ? 'Print every student enrolled in '.$selectedCourse->course_code.' (current filters)' : 'Choose a course in the filters first' }}">
            <i class="fas fa-book"></i> {{ __('បោះពុម្ពតាមវគ្គសិក្សា (Print Transcripts by Course)') }}{{ $selectedCourse ? ' · '.$selectedCourse->course_code : '' }}
        </button>
    </div>

    {{-- Posted to the transcript printer in a new tab. --}}
    <form method="POST" action="{{ route('students.transcripts') }}" target="_blank" id="printForm" class="d-none">
        @csrf
        <input type="hidden" name="print" value="1">
        @foreach ($f as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <div id="printIds"></div>
    </form>
@endif

<div class="lms-card">
    <div class="lms-card-head">
        <h3 id="students-title"><i class="fas fa-user-graduate text-primary" aria-hidden="true"></i> {{ __('បញ្ជីនិស្សិត') }}</h3>
        @if ($canPrint && $students->total())
        <button type="button" class="btn-lms-soft" id="btnSelectMatching" title="Select every student matching the current filters">
            <i class="fas fa-check-double"></i> {{ __('ជ្រើសទាំងអស់ដែលត្រូវតម្រង') }} ({{ $students->total() }})
        </button>
        @endif
        @perm('students.create')
        <a href="{{ route('students.create') }}" class="btn-lms">
            <i class="fas fa-plus" aria-hidden="true"></i> {{ __('បង្កើតនិស្សិត') }}
        </a>
        @endperm
    </div>
        <div class="table-responsive">
            <table class="table table-hover students-table w-100 mb-0" aria-labelledby="students-title">
                <thead>
                    <tr>
                        @if ($canPrint)
                            <th class="check-cell"><input type="checkbox" class="stu-check" id="checkPage" aria-label="Select all students on this page" title="Select all on this page"></th>
                        @endif
                        <th scope="col">{{ __('ល.រ') }}</th>
                        <th scope="col">{{ __('កូដ') }}</th>
                        <th scope="col">{{ __('និស្សិត') }}</th>
                        <th scope="col">{{ __('ភេទ') }}</th>
                        <th scope="col">{{ __('លេខទូរស័ព្ទ') }}</th>
                        <th scope="col">{{ __('វគ្គសិក្សា') }}</th>
                        <th scope="col">{{ __('ស្ថានភាព') }}</th>
                        <th scope="col" class="text-right">{{ __('សកម្មភាព') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr data-id="{{ $student->student_id }}">
                            @if ($canPrint)
                                <td class="check-cell"><input type="checkbox" class="stu-check row-check" value="{{ $student->student_id }}" aria-label="Select {{ $student->student_code }}"></td>
                            @endif
                            <td>{{ $students->firstItem() + $loop->index }}</td>
                            <td><span class="lms-code">{{ $student->student_code }}</span></td>
                            <td>
                                <div class="lms-person">
                                    <span class="lms-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($student->khmer_name ?: $student->latin_name ?: '?', 0, 1)) }}</span>
                                    <div>
                                        <div class="kh">{{ $student->khmer_name ?: '—' }}</div>
                                        <div class="latin">{{ $student->latin_name ?: '—' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $student->gender ?: '—' }}</td>
                            <td>{{ $student->phone ?: '—' }}</td>
                            <td>{{ $student->enrollments_count }}</td>
                            <td>
                                @if($student->archived_at)
                                    <span class="student-status" title="{{ __('បានរក្សាទុកក្នុងបណ្ណសារ') }} {{ $student->archived_at->format('d/m/Y') }}"><i class="fas fa-archive mr-1"></i>{{ __('បណ្ណសារ') }}</span>
                                @elseif($student->status == 'active')
                                    <span class="student-status is-active">{{ __('សកម្ម') }}</span>
                                @else
                                    <span class="student-status">{{ __('ផ្អាក') }}</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="student-actions">
                                    <a href="{{ route('students.show', $student) }}" class="btn-lms-soft" title="{{ __('មើលព័ត៌មានលម្អិត (View details)') }}" aria-label="View details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if ($canPrint)
                                        <a href="{{ route('students.transcript', [$student, 'print' => 1]) }}" target="_blank" rel="noopener" class="btn-lms-soft" title="{{ __('បោះពុម្ពប្រតិបត្តិពិន្ទុ (Print transcript)') }}" aria-label="Print transcript">
                                            <i class="fas fa-scroll"></i>
                                        </a>
                                    @endif
                                    @perm('students.update')
                                    <a href="{{ route('students.edit', $student) }}" class="btn-lms-soft" title="{{ __('កែប្រែ') }}" aria-label="{{ __('កែប្រែ') }} {{ $student->student_code }}">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @endperm
                                    @perm('students.delete')
                                    @if ($student->archived_at)
                                    <form action="{{ route('students.restore', $student) }}" method="POST" onsubmit="return confirm(@js(__('ស្ដារនិស្សិតនេះវិញ? គណនីចូលប្រើនឹងបើកវិញ។ (Restore this student?)')));">
                                        @csrf
                                        <button type="submit" class="btn-lms-soft" title="{{ __('ស្ដារវិញ (Restore)') }}" aria-label="Restore">
                                            <i class="fas fa-undo"></i>
                                        </button>
                                    </form>
                                    @else
                                    <form action="{{ route('students.destroy', $student) }}" method="POST" onsubmit="return confirm(@js(__("រក្សាទុកនិស្សិតនេះក្នុងបណ្ណសារ?\nប្រវត្តិសិក្សាទាំងអស់នៅដដែល ហើយអាចស្ដារវិញបាន។ គណនីចូលប្រើនឹងត្រូវបិទ។\n(Archive this student? Their history is kept.)")));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-lms-soft text-danger" title="{{ __('រក្សាទុកក្នុងបណ្ណសារ (Archive)') }}" aria-label="Archive">
                                            <i class="fas fa-archive"></i>
                                        </button>
                                    </form>
                                    @endif
                                    @endperm
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canPrint ? 9 : 8 }}">
                                <div class="lms-empty">
                                    <i class="fas fa-user-slash"></i>
                                    @if ($f)
                                        <p class="mb-1">{{ __('គ្មាននិស្សិតត្រូវនឹងតម្រងទេ · No students match these filters.') }}</p>
                                        <a href="{{ route('students.index') }}" class="btn-lms-soft">{{ __('កំណត់ឡើងវិញ') }}</a>
                                    @else
                                        <p class="mb-0">{{ __('មិនទាន់មានទិន្នន័យនិស្សិតនៅឡើយទេ') }}</p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->total() > 0)
            <div class="stu-pagination">
                <span class="summary">{{ __('បង្ហាញ') }} {{ $students->firstItem() }}–{{ $students->lastItem() }} {{ __('នៃ') }} {{ $students->total() }} (Showing {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ $students->total() }})</span>
                {{ $students->onEachSide(1)->links('pagination::bootstrap-4') }}
            </div>
        @endif
</div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $('#toggleFilters').on('click', function () {
        const open = $('#studentFilters').prop('hidden');
        $('#studentFilters').prop('hidden', !open);
        $(this).attr('aria-expanded', String(open)).find('.fa-chevron-down, .fa-chevron-up').toggleClass('fa-chevron-down fa-chevron-up');
        $('#filterSummary').toggleClass('d-none', !open && !$('#filterSummary .chip').length);
    });
    // ---- Filters: dependent dropdowns + loading state ----
    function narrow($select, attr, parentVal) {
        $select.find('option[' + attr + ']').each(function () {
            const show = !parentVal || String($(this).attr(attr)) === String(parentVal);
            $(this).prop('hidden', !show).prop('disabled', !show);
        });
        if ($select.find('option:selected').prop('disabled')) $select.val('');
    }
    $('#f_year').on('change', () => narrow($('#f_sem'), 'data-year', $('#f_year').val())).trigger('change');
    $('#f_fac').on('change', () => narrow($('#f_dep'), 'data-faculty', $('#f_fac').val())).trigger('change');
    $('#filterForm').on('submit', function () {
        $(this).find('select, input').filter(function () { return !this.value; }).prop('disabled', true); // clean URLs
        $('#filterLoading').addClass('show');
    });

    @if ($canPrint)
    // ---- Selection: kept across pages (per filter set) in sessionStorage; a Set prevents duplicates ----
    const key = 'students.selection:' + @json(http_build_query($f));
    const limit = {{ $printLimit }};
    const total = {{ $students->total() }};
    let selected = new Set(JSON.parse(sessionStorage.getItem(key) || '[]'));
    let allMatching = sessionStorage.getItem(key + ':all') === '1';

    function save() {
        sessionStorage.setItem(key, JSON.stringify([...selected]));
        sessionStorage.setItem(key + ':all', allMatching ? '1' : '0');
    }
    function render() {
        const n = allMatching ? total : selected.size;
        $('#selCount').text(n);
        $('#selHint').text(allMatching ? @js(__('· ទាំងអស់ដែលត្រូវតម្រង (all matching filters)')) : (n > limit ? '· max ' + limit : ''));
        $('#bulkBar').toggleClass('has-selection', n > 0);
        $('#btnClearSel').prop('disabled', n === 0);
        $('#btnPrintSelected').prop('disabled', n === 0 || n > limit);
        $('.row-check').each(function () {
            const on = allMatching || selected.has(Number(this.value));
            this.checked = on;
            $(this).closest('tr').toggleClass('is-selected', on);
        });
        const rows = $('.row-check').length, onPage = $('.row-check:checked').length;
        $('#checkPage').prop('checked', rows > 0 && onPage === rows).prop('indeterminate', onPage > 0 && onPage < rows);
    }
    // Leaving "all matching" mode by unticking one student: materialise the visible page minus that one.
    function leaveAllMode() {
        if (!allMatching) return;
        allMatching = false;
        $('.row-check').each(function () { selected.add(Number(this.value)); });
    }

    $(document).on('change', '.row-check', function () {
        leaveAllMode();
        const id = Number(this.value);
        this.checked ? selected.add(id) : selected.delete(id);
        save(); render();
    });
    $('#checkPage').on('change', function () {
        leaveAllMode();
        const on = this.checked;
        $('.row-check').each(function () { on ? selected.add(Number(this.value)) : selected.delete(Number(this.value)); });
        save(); render();
    });
    $('#btnSelectMatching').on('click', function () {
        if (total > limit) { alert('There are ' + total + ' matching students; at most ' + limit + ' transcripts can be printed at once. Narrow the filters.'); return; }
        allMatching = true; selected.clear(); save(); render();
    });
    $('#btnClearSel').on('click', function () { allMatching = false; selected.clear(); save(); render(); });

    function submitPrint(all) {
        const $ids = $('#printIds').empty();
        if (all) {
            $ids.append('<input type="hidden" name="all" value="1">');
        } else {
            [...selected].forEach(id => $ids.append($('<input type="hidden" name="student_ids[]">').val(id)));
        }
        $('#printForm').trigger('submit');
    }
    $('#btnPrintSelected').on('click', () => submitPrint(allMatching));
    $('#btnPrintCourse').on('click', function () {
        // A selection (if any) narrows the course print to those students; otherwise everyone in the course.
        if (!allMatching && selected.size > 0) submitPrint(false);
        else if (total > limit) alert('There are ' + total + ' students in this course; at most ' + limit + ' can be printed at once. Narrow the filters.');
        else submitPrint(true);
    });

    render();
    @endif
});
</script>
@endpush
