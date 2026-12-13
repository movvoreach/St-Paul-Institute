@extends('layouts.master')

@section('title', 'និស្សិត | LMS')

@section('content')

<style>
    /* ==========================================================
       Student Management — Modern LMS UI (View-only styling)
       ========================================================== */

    .students-page-header {
        margin-bottom: 1.5rem;
    }

    .students-page-header .page-icon {
        width: 48px;
        height: 48px;
        border-radius: 8px;
        background: #eef7fc;
        color: #0568a0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        margin-right: 0.85rem;
        flex-shrink: 0;
    }

    .students-page-header h1 {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 0.15rem;
        letter-spacing: 0;
    }

    .students-page-header .text-muted {
        font-size: 0.875rem;
        color: #8a94a6 !important;
    }

    .students-page-header .breadcrumb {
        background: transparent;
        padding: 0;
        margin: 0;
        font-size: 0.8125rem;
    }

    .students-page-header .breadcrumb-item a {
        color: #6b7280;
        text-decoration: none;
    }

    .students-page-header .breadcrumb-item.active {
        color: #0568a0;
        font-weight: 600;
    }

    .alert-modern {
        border: none;
        border-radius: 12px;
        padding: 0.9rem 1.1rem;
        font-size: 0.9rem;
        box-shadow: 0 2px 6px rgba(16, 24, 40, 0.06);
        border-left: 4px solid #0568a0;
    }

    /* ---------- Card ---------- */
    .students-card {
        border: none;
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.06), 0 8px 24px -12px rgba(16, 24, 40, 0.08);
        overflow: hidden;
    }

    .students-card .card-header {
        background: #fff;
        border-bottom: 1px solid #eef0f3;
        padding: 1rem 1.25rem;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .students-card .card-title {
        font-size: 1rem;
        font-weight: 700;
        color: #1f2937;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .students-card .card-title .count-pill {
        background: #f3f4f6;
        color: #4b5563;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.15rem 0.6rem;
        border-radius: 999px;
    }

    .students-card .card-body {
        padding: 0;
    }

    /* ---------- Buttons ---------- */
    .btn-add-student {
        background: #0568a0;
        border: none;
        color: #fff;
        font-weight: 600;
        font-size: 0.85rem;
        padding: 0.6rem 1.15rem;
        border-radius: 8px;
        box-shadow: 0 2px 6px rgba(5, 104, 160, 0.25);
        transition: background 0.15s ease, transform 0.1s ease;
    }

    .btn-add-student:hover {
        background: #045280;
        color: #fff;
        transform: translateY(-1px);
    }

    .btn-icon-action {
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        border: 1px solid transparent;
        font-size: 0.8rem;
        transition: all 0.15s ease;
    }

    .btn-icon-view {
        background: #eff8ff;
        color: #0568a0;
        border-color: #bae0f7;
    }

    .btn-icon-view:hover {
        background: #dbeefa;
        color: #045280;
    }

    .btn-icon-edit {
        background: #fff7ed;
        color: #c2760a;
        border-color: #fde3c0;
    }

    .btn-icon-edit:hover {
        background: #ffedd5;
        color: #9a5b08;
    }

    .btn-icon-delete {
        background: #fef2f2;
        color: #dc2626;
        border-color: #fecaca;
    }

    .btn-icon-delete:hover {
        background: #fee2e2;
        color: #b91c1c;
    }

    .btn-add-student:focus-visible,
    .btn-icon-action:focus-visible {
        outline: 2px solid #0568a0;
        outline-offset: 2px;
    }

    /* ---------- Table ---------- */
    .table-responsive-students {
        overflow-x: auto;
    }

    table.students-table {
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
        min-width: 900px;
    }

    table.students-table thead th {
        background: #f9fafb;
        color: #6b7280;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0;
        border: none;
        border-bottom: 1px solid #eef0f3;
        padding: 0.9rem 1rem;
        white-space: nowrap;
    }

    table.students-table tbody td {
        border: none;
        border-bottom: 1px solid #f1f2f5;
        padding: 0.9rem 1rem;
        vertical-align: middle;
        font-size: 0.875rem;
        color: #374151;
    }

    table.students-table tbody tr {
        transition: background 0.15s ease;
    }

    table.students-table tbody tr:last-child td {
        border-bottom: none;
    }

    table.students-table tbody tr:hover {
        background: #f8f9fc;
    }

    .row-index {
        color: #9ca3af;
        font-weight: 600;
        font-size: 0.8rem;
    }

    .student-code-pill {
        background: #f3f4f6;
        color: #4b5563;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.2rem 0.6rem;
        border-radius: 6px;
        display: inline-block;
        letter-spacing: 0.02em;
    }

    .student-identity {
        display: flex;
        align-items: center;
        gap: 0.7rem;
    }

    .student-avatar {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: linear-gradient(135deg, #eef7fc, #d6ecf8);
        color: #0568a0;
        font-weight: 700;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .student-names .khmer-name {
        font-weight: 700;
        color: #1f2937;
        font-size: 0.9rem;
        line-height: 1.25;
    }

    .student-names .latin-name {
        color: #6b7280;
        font-size: 0.78rem;
        line-height: 1.25;
    }

    .gender-tag {
        font-size: 0.78rem;
        color: #4b5563;
        background: #f3f4f6;
        padding: 0.2rem 0.55rem;
        border-radius: 6px;
        display: inline-block;
    }

    .phone-cell {
        font-size: 0.85rem;
        color: #374151;
        white-space: nowrap;
    }

    .phone-cell i {
        color: #9ca3af;
        margin-right: 0.35rem;
    }

    /* ---------- Status badges ---------- */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.3rem 0.7rem;
        border-radius: 999px;
        line-height: 1;
    }

    .status-badge .dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        display: inline-block;
    }

    .status-active {
        background: #ecfdf5;
        color: #059669;
    }

    .status-active .dot {
        background: #10b981;
    }

    .status-inactive {
        background: #f3f4f6;
        color: #6b7280;
    }

    .status-inactive .dot {
        background: #9ca3af;
    }

    .actions-cell {
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }

    /* ---------- Empty state ---------- */
    .students-empty {
        text-align: center;
        padding: 3.5rem 1.5rem;
        color: #9ca3af;
    }

    .students-empty i {
        font-size: 2.25rem;
        margin-bottom: 0.75rem;
        color: #d1d5db;
    }

    /* ---------- Responsive ---------- */
    @media (max-width: 576px) {
        .students-card .card-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .btn-add-student {
            width: 100%;
            text-align: center;
        }
    }
</style>

<section class="content-header px-0">
    <div class="container-fluid px-0">
        <div class="row mb-2 align-items-center students-page-header">
            <div class="col-sm-7 d-flex align-items-center">
                <span class="page-icon"><i class="fas fa-user-graduate"></i></span>
                <div>
                    <h1 class="mb-1">និស្សិត</h1>
                    <p class="text-muted mb-0">គ្រប់គ្រងបញ្ជីនិស្សិតសម្រាប់ប្រព័ន្ធ LMS។</p>
                </div>
            </div>
            <div class="col-sm-5">
                <ol class="breadcrumb float-sm-right mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ផ្ទាំងគ្រប់គ្រង</a></li>
                    <li class="breadcrumb-item active">និស្សិត</li>
                </ol>
            </div>
        </div>
    </div>
</section>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show alert-modern" role="alert">
        {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<style>
    /* ---------- Filter panel ---------- */
    .stu-filter { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 16px 18px; margin-bottom: 16px; }
    .stu-filter .grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(min(100%,190px),1fr)); gap: 14px; margin-top: 16px; }
    .stu-filter .grid[hidden] { display: none; }
    .stu-filter .search-row { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; }
    .stu-filter #f_q { flex: 1 1 280px; min-width: 0; height: 42px; }
    .stu-filter .btn-filter { font-size: 14px; height: 42px; }
    .stu-filter #toggleFilters { color: #045280; border: 1px solid #cbd5e1; background: white; }
    .stu-filter #toggleFilters[aria-expanded="true"] { background: #eef8ff; border-color: #91c6e5; }
    .students-card #btnSelectMatching { font-size: 13px; color: #0568a0; }
    @media (max-width: 640px) {
        .stu-filter #f_q { flex-basis: 100%; }
        .stu-filter .btn-filter { flex: 1 0 auto; justify-content: center; }
        .stu-bulk#bulkBar { position: static; }
        .stu-bulk .count { flex-wrap: wrap; }
    }
    .stu-filter label { display: block; font-size: 12.5px; font-weight: 600; color: #475569; margin-bottom: 4px; }
    .stu-filter .form-control { height: 40px; border-radius: 8px; font-size: 14px; }

    .stu-filter .filter-summary { display: flex; }
    .stu-filter .chips { display: flex; flex-wrap: wrap; gap: 6px; margin-right: auto; }
    .stu-filter .chip { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 99px; background: #eff8ff; color: #045280; font-size: 12px; font-weight: 600; }
    .btn-filter { height: 40px; padding: 0 16px; border-radius: 8px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }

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
    .enroll-count { display: inline-block; min-width: 26px; padding: 2px 8px; border-radius: 99px; background: #f1f5f9; font-size: 12px; font-weight: 700; color: #475569; text-align: center; }

    .stu-pagination { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 20px; border-top: 1px solid #eef0f3; }
    .stu-pagination .summary { color: #64748b; font-size: 13px; }
    .stu-pagination .pagination { margin: 0; }
    .stu-loading { display: none; align-items: center; gap: 8px; color: #64748b; font-size: 13px; }
    .stu-loading.show { display: inline-flex; }
</style>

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
<form method="GET" action="{{ route('students.index') }}" class="stu-filter" id="filterForm" aria-label="Filter students">
    @if ($selectedCourse)
        <div class="d-flex align-items-center flex-wrap mb-3">
            <strong class="mr-auto">{{ $selectedCourse->course_code }} · {{ $selectedCourse->course_name }}</strong>
            @perm('courses.view')
                <a href="{{ route('courses.index') }}" class="btn btn-sm btn-link">
                    <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> ត្រឡប់ទៅវគ្គសិក្សា
                </a>
            @endperm
        </div>
    @endif
    <div class="search-row">
        <input type="search" name="q" id="f_q" class="form-control" value="{{ $f['q'] ?? '' }}" aria-label="ស្វែងរក (Search)" placeholder="ឈ្មោះ ឬ កូដនិស្សិត · Student name or ID" maxlength="100">
        <button type="button" class="btn btn-filter" id="toggleFilters" aria-controls="studentFilters" aria-expanded="false">
            <i class="fas fa-sliders-h"></i> តម្រង (Filters) <i class="fas fa-chevron-down"></i>
        </button>
        <button type="submit" class="btn btn-primary btn-filter"><i class="fas fa-search"></i> ស្វែងរក (Search)</button>
        <span class="stu-loading" id="filterLoading"><i class="fas fa-spinner fa-spin"></i> កំពុងស្វែងរក…</span>
    </div>
    <div class="grid" id="studentFilters" hidden>
        <div>
            <label for="f_year">ឆ្នាំសិក្សា (Academic year)</label>
            <select name="academic_year_id" id="f_year" class="form-control">
                <option value="">— ទាំងអស់ (All) —</option>
                @foreach ($options['years'] as $y)
                    <option value="{{ $y->academic_year_id }}" @selected(($f['academic_year_id'] ?? null) == $y->academic_year_id)>{{ $y->year_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f_sem">ឆមាស (Semester)</label>
            <select name="semester_id" id="f_sem" class="form-control">
                <option value="">— ទាំងអស់ (All) —</option>
                @foreach ($options['semesters'] as $s)
                    <option value="{{ $s->semester_id }}" data-year="{{ $s->academic_year_id }}" @selected(($f['semester_id'] ?? null) == $s->semester_id)>{{ $s->semester_name }}{{ $s->year_name ? ' · '.$s->year_name : '' }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f_fac">មហាវិទ្យាល័យ (Faculty)</label>
            <select name="faculty_id" id="f_fac" class="form-control">
                <option value="">— ទាំងអស់ (All) —</option>
                @foreach ($options['faculties'] as $fa)
                    <option value="{{ $fa->faculty_id }}" @selected(($f['faculty_id'] ?? null) == $fa->faculty_id)>{{ $fa->faculty_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f_dep">ដេប៉ាតឺម៉ង់ (Department)</label>
            <select name="department_id" id="f_dep" class="form-control">
                <option value="">— ទាំងអស់ (All) —</option>
                @foreach ($options['departments'] as $d)
                    <option value="{{ $d->department_id }}" data-faculty="{{ $d->faculty_id }}" @selected(($f['department_id'] ?? null) == $d->department_id)>{{ $d->department_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f_course">វគ្គសិក្សា (Course)</label>
            <select name="course_id" id="f_course" class="form-control">
                <option value="">— ទាំងអស់ (All) —</option>
                @foreach ($options['courses'] as $c)
                    <option value="{{ $c->course_id }}" @selected(($f['course_id'] ?? null) == $c->course_id)>{{ $c->course_code }} — {{ $c->course_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f_status">ស្ថានភាព (Status)</label>
            <select name="status" id="f_status" class="form-control">
                <option value="">— ទាំងអស់ (All) —</option>
                @foreach ($options['statuses'] as $st)
                    <option value="{{ $st }}" @selected(($f['status'] ?? null) === $st)>{{ ['active' => 'សកម្ម (Active)', 'inactive' => 'ផ្អាក (Inactive)', 'archived' => 'បណ្ណសារ (Archived)'][$st] ?? \Illuminate\Support\Str::headline($st) }}</option>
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
        <a href="{{ route('students.index') }}" class="btn btn-sm btn-link" id="btnReset"><i class="fas fa-undo"></i> កំណត់ឡើងវិញ (Reset)</a>
    </div>
</form>

{{-- ================= Bulk toolbar (transcript printers only) ================= --}}
@if ($canPrint)
    <div class="stu-bulk {{ $selectedCourse ? 'has-course' : '' }}" id="bulkBar" role="region" aria-label="Selected students">
        <span class="count" aria-live="polite"><span class="n" id="selCount">0</span> បានជ្រើស (selected) <small id="selHint"></small></span>

        <button type="button" class="btn btn-light" id="btnClearSel" disabled><i class="fas fa-times"></i> សម្អាត (Clear)</button>
        <button type="button" class="btn btn-transcript" id="btnPrintSelected" disabled><i class="fas fa-print"></i> បោះពុម្ពប្រតិបត្តិពិន្ទុដែលបានជ្រើស (Print Selected Transcripts)</button>
        <button type="button" class="btn btn-outline-primary" id="btnPrintCourse" @disabled(! $selectedCourse)
            title="{{ $selectedCourse ? 'Print every student enrolled in '.$selectedCourse->course_code.' (current filters)' : 'Choose a course in the filters first' }}">
            <i class="fas fa-book"></i> បោះពុម្ពតាមវគ្គសិក្សា (Print Transcripts by Course){{ $selectedCourse ? ' · '.$selectedCourse->course_code : '' }}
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

<div class="card students-card">
    <div class="card-header">
        <h3 class="card-title mb-0">
            បញ្ជីនិស្សិត
            <span class="count-pill">{{ $students->total() }}</span>
        </h3>
        @if ($canPrint && $students->total())
        <button type="button" class="btn btn-light" id="btnSelectMatching" title="Select every student matching the current filters">
            <i class="fas fa-check-double"></i> ជ្រើសទាំងអស់ដែលត្រូវតម្រង ({{ $students->total() }})
        </button>
        @endif
        @perm('students.create')
        <a href="{{ route('students.create') }}" class="btn btn-add-student ml-auto">
            <i class="fas fa-plus mr-1"></i>
            បន្ថែមនិស្សិត
        </a>
        @endperm
    </div>
    <div class="card-body">
        <div class="table-responsive-students">
            <table class="table students-table">
                <thead>
                    <tr>
                        @if ($canPrint)
                            <th class="check-cell"><input type="checkbox" class="stu-check" id="checkPage" aria-label="Select all students on this page" title="Select all on this page"></th>
                        @endif
                        <th>ល.រ</th>
                        <th>កូដ</th>
                        <th>និស្សិត</th>
                        <th>ភេទ</th>
                        <th>លេខទូរស័ព្ទ</th>
                        <th class="text-center">វគ្គ (Courses)</th>
                        <th>ស្ថានភាព</th>
                        <th class="text-center">សកម្មភាព</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr data-id="{{ $student->student_id }}">
                            @if ($canPrint)
                                <td class="check-cell"><input type="checkbox" class="stu-check row-check" value="{{ $student->student_id }}" aria-label="Select {{ $student->student_code }}"></td>
                            @endif
                            <td class="row-index">{{ $students->firstItem() + $loop->index }}</td>
                            <td><span class="student-code-pill">{{ $student->student_code }}</span></td>
                            <td>
                                <div class="student-identity">
                                    <div class="student-avatar">
                                        {{ mb_strtoupper(mb_substr($student->khmer_name ?: $student->latin_name ?: '?', 0, 1)) }}
                                    </div>
                                    <div class="student-names">
                                        <div class="khmer-name">{{ $student->khmer_name ?: '-' }}</div>
                                        <div class="latin-name">{{ $student->latin_name ?: '-' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="gender-tag">{{ $student->gender }}</span></td>
                            <td class="phone-cell"><i class="fas fa-phone-alt"></i>{{ $student->phone }}</td>
                            <td class="text-center"><span class="enroll-count" title="Course enrollments">{{ $student->enrollments_count }}</span></td>
                            <td>
                                @if($student->archived_at)
                                    <span class="status-badge status-inactive" title="បានរក្សាទុកក្នុងបណ្ណសារ {{ $student->archived_at->format('d/m/Y') }}"><i class="fas fa-archive mr-1"></i>បណ្ណសារ</span>
                                @elseif($student->status == 'active')
                                    <span class="status-badge status-active"><span class="dot"></span>សកម្ម</span>
                                @else
                                    <span class="status-badge status-inactive"><span class="dot"></span>ផ្អាក</span>
                                @endif
                            </td>
                            <td>
                                <div class="actions-cell justify-content-center">
                                    <a href="{{ route('students.show', $student) }}" class="btn-icon-action btn-icon-view" title="មើលព័ត៌មានលម្អិត (View details)" aria-label="View details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if ($canPrint)
                                        <a href="{{ route('students.transcript', [$student, 'print' => 1]) }}" target="_blank" rel="noopener" class="btn-icon-action btn-icon-view" title="បោះពុម្ពប្រតិបត្តិពិន្ទុ (Print transcript)" aria-label="Print transcript">
                                            <i class="fas fa-scroll"></i>
                                        </a>
                                    @endif
                                    @perm('students.update')
                                    <a href="{{ route('students.edit', $student) }}" class="btn-icon-action btn-icon-edit" title="កែសម្រួល">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @endperm
                                    @perm('students.delete')
                                    @if ($student->archived_at)
                                    <form action="{{ route('students.restore', $student) }}" method="POST" class="d-inline" onsubmit="return confirm('ស្ដារនិស្សិតនេះវិញ? គណនីចូលប្រើនឹងបើកវិញ។ (Restore this student?)');">
                                        @csrf
                                        <button type="submit" class="btn-icon-action btn-icon-edit" title="ស្ដារវិញ (Restore)" aria-label="Restore">
                                            <i class="fas fa-undo"></i>
                                        </button>
                                    </form>
                                    @else
                                    <form action="{{ route('students.destroy', $student) }}" method="POST" class="d-inline" onsubmit="return confirm('រក្សាទុកនិស្សិតនេះក្នុងបណ្ណសារ?
ប្រវត្តិសិក្សាទាំងអស់នៅដដែល ហើយអាចស្ដារវិញបាន។ គណនីចូលប្រើនឹងត្រូវបិទ។
(Archive this student? Their history is kept.)');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-icon-action btn-icon-delete" title="រក្សាទុកក្នុងបណ្ណសារ (Archive)" aria-label="Archive">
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
                                <div class="students-empty">
                                    <i class="fas fa-user-slash"></i>
                                    @if ($f)
                                        <p class="mb-1">គ្មាននិស្សិតត្រូវនឹងតម្រងទេ · No students match these filters.</p>
                                        <a href="{{ route('students.index') }}" class="btn btn-sm btn-light mt-1"><i class="fas fa-undo"></i> កំណត់ឡើងវិញ (Reset filters)</a>
                                    @else
                                        <p class="mb-0">មិនទាន់មានទិន្នន័យនិស្សិតនៅឡើយទេ</p>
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
                <span class="summary">បង្ហាញ {{ $students->firstItem() }}–{{ $students->lastItem() }} នៃ {{ $students->total() }} (Showing {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ $students->total() }})</span>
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
        $('#selHint').text(allMatching ? '· ទាំងអស់ដែលត្រូវតម្រង (all matching filters)' : (n > limit ? '· max ' + limit : ''));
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
