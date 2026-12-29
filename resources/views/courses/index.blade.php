@extends('layouts.master')

@section('title', __('វគ្គសិក្សា | LMS'))

@php
    /*
     | Presentation-only helpers.
     | No backend / controller / model / route changes.
     */

    $teacherNames = $teachers->keyBy('teacher_id')->map(function ($teacher) {
        $fullName = trim((string) $teacher->full_name);

        return $fullName !== '' ? $fullName : trim($teacher->first_name . ' ' . $teacher->last_name);
    });

    $courseTeacherNames = function ($course) use ($assignedTeachersMap, $teacherNames) {
        return collect($assignedTeachersMap[$course->course_id] ?? [])
            ->map(fn ($teacherId) => $teacherNames[$teacherId] ?? null)
            ->filter()
            ->values();
    };

    $courseEnrollmentCount = fn ($course) =>
        (int) collect($enrolledStudentsMap[$course->course_id] ?? [])->count();

    $statusStyles = [
        'public'    => ['badge' => 'badge-success', 'icon' => 'fa-globe', 'label' => __('សាធារណៈ (Public)')],
        'published' => ['badge' => 'badge-success', 'icon' => 'fa-check-circle', 'label' => __('បានផ្សព្វផ្សាយ (Published)')],
        'private'   => ['badge' => 'badge-warning', 'icon' => 'fa-lock', 'label' => __('ឯកជន (Private)')],
        'draft'     => ['badge' => 'badge-secondary', 'icon' => 'fa-pencil-alt', 'label' => __('ព្រាង (Draft)')],
    ];

    $courseStatus = function ($visibility) use ($statusStyles) {
        $visibility = is_string($visibility) ? trim($visibility) : '';

        if ($visibility === '') {
            return [
                'badge' => 'badge-light border text-muted',
                'icon' => 'fa-circle',
                'label' => __('មិនបានកំណត់ (Not set)')
            ];
        }

        return $statusStyles[strtolower($visibility)]
            ?? [
                'badge' => 'badge-info',
                'icon' => 'fa-circle',
                'label' => \Illuminate\Support\Str::headline($visibility)
            ];
    };

    $thumbnailStyles = [
        'course-thumb-green',
        'course-thumb-teal',
        'course-thumb-blue',
        'course-thumb-emerald',
        'course-thumb-sage',
        'course-thumb-darkgreen'
    ];

    $courseThumbnail = fn ($course) =>
        $thumbnailStyles[abs((int) $course->course_id) % count($thumbnailStyles)];

    $initialsOf = function ($value) {
        $value = trim((string) $value);

        if ($value === '') {
            return '?';
        }

        return \Illuminate\Support\Str::upper(
            collect(preg_split('/[\s._-]+/u', $value))
                ->filter()
                ->map(fn ($part) => mb_substr($part, 0, 1))
                ->take(2)
                ->implode('')
        );
    };

    $categoryOptions = $courses->pluck('category')
        ->filter()
        ->unique('course_category_id')
        ->sortBy('category_name')
        ->values();

    $courseSummary = [
        ['icon' => 'fa-book', 'tint' => 'info', 'value' => $courses->count(), 'label' => __('វគ្គសិក្សាសរុប')],
        ['icon' => 'fa-user-graduate', 'tint' => 'hero', 'value' => $courses->sum(fn ($c) => $courseEnrollmentCount($c)), 'label' => __('ការចុះឈ្មោះសិស្ស')],
        ['icon' => 'fa-play-circle', 'tint' => 'ok', 'value' => $courses->sum(fn ($c) => $c->lessons_count ?? $c->lessons->count()), 'label' => __('មេរៀនសរុប')],
        ['icon' => 'fa-user-slash', 'tint' => 'warn', 'value' => $courses->filter(fn ($c) => $courseTeacherNames($c)->isEmpty())->count(), 'label' => __('មិនទាន់មានគ្រូ')],
    ];

    $statusOptions = $courses->pluck('visibility')
        ->map(fn ($visibility) => trim((string) $visibility))
        ->filter()
        ->unique()
        ->sort()
        ->values();
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
@endpush

@section('content')

<style>
    /* =========================================================
       SCHOOL LMS - COURSE MANAGEMENT
       Clean / Modern / Professional / SPI Blue
       ========================================================= */

    .course-page {
        --green: #0568a0;
        --green-dark: #045280;
        --green-deep: #0a3d63;
        --green-soft: #eef7fc;
        --green-light: #d6ecf8;

        --surface: #ffffff;
        --background: #f8fafc;
        --border: #e5e7eb;

        --text: #1f2937;
        --text-secondary: #4b5563;
        --muted: #6b7280;

        --danger: #dc2626;
        --warning: #d97706;

        --radius: 10px;

        color: var(--text);
    }
    .course-page .course-toolbar.course-controls { border-radius: var(--ui-radius); box-shadow: var(--ui-shadow); margin-bottom: 1rem; }
    .course-page .course-catalogue-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .75rem;
        margin-bottom: 1rem;
    }
    .course-page .course-catalogue-head h2 {
        margin: 0;
        font: 600 1.05rem/1.7 var(--app-font);
    }
    .course-page .course-catalogue-head h2 i { margin-right: .35rem; }
    .course-page .course-controls-row #courseSearchInput,
    .course-page #courseFiltersButton { border-radius: .25rem; height: 42px; }
    .course-page .course-view-switch { border-radius: .3rem; }
    .course-page .course-controls #courseFilterOptions select { border-radius: .25rem; }
    .course-page .course-view-switch button { border-radius: .25rem; }
    .course-page #courseCardGrid.is-list { border-radius: .3rem; box-shadow: var(--ui-shadow); }
    .course-page .is-list .course-list-head { background: #f8fafc; color: #354358; }
    .course-page .is-list .course-card { background: #fff; }
    .course-page .is-list .course-card:hover { background: #f8fafc; }
    .course-page .course-card-actions .course-action-primary { background: var(--ui-primary) !important; border-color: var(--ui-primary) !important; box-shadow: none !important; border-radius: .25rem; }
    .course-page .course-card-actions .course-more { border-radius: .25rem; }
    .course-page .is-list .course-card-title { font: 600 1rem/1.65 var(--app-font); }
    .course-page .is-list .course-list-code { font-size: .83rem; color: #52637a; }
    .course-page .is-list .course-card-stats { flex-direction: column; align-items: flex-start; }
    .course-page .is-list .course-card-actions { justify-content: center; align-items: center; }
    .course-page .is-list .course-action-primary { flex: 0 0 auto; }
    .course-page .lms-stat.hero .label { color: var(--ui-muted); }
    .course-page .lms-stat.hero .value { color: var(--ui-ink); }
    .course-page .is-list .course-list-head span:last-child { text-align: center; }
    .course-page .course-card-actions .course-menu .btn.course-action-icon { line-height: 1.65; }
    .course-page .course-card-actions .course-more { min-height: 42px; }
    .course-page .course-card-actions .btn.course-action-primary { padding: .4rem .9rem; gap: .2rem; }

    .course-page .course-approval-tabs { padding: 0 .25rem; margin-bottom: 1rem; }
    .course-page .course-approval-tabs a { font-size: .9rem; line-height: 1.8; }
    .course-page .course-approval-tabs a.active { color: var(--ui-primary); }
    .course-page .course-approval-tabs a.attention:not(.active) .count { background: #fff0c2; color: #874e00; }
    .course-page .course-approval-tabs a:focus-visible { outline-offset: -2px; }
    #enrollStudentModal .modal-body { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 1rem; }
    #enrollStudentModal .form-group { margin: 0; min-width: 0; }
    #enrollStudentModal .form-group:first-child, #enrollStudentModal .form-group:last-child { grid-column: 1 / -1; }
    @media (max-width: 767.98px) {
        .course-page .lms-stats { grid-template-columns: repeat(2,minmax(0,1fr)); }
        .course-page .lms-stats .lms-stat { min-height: 0; padding: .8rem; }
        .course-page .lms-stat .ico { display: none; }
        .course-page .course-catalogue-head .btn-lms { width: 100%; }
        #enrollStudentModal .modal-body { grid-template-columns: minmax(0,1fr); }
    }

    /* =========================================================
       ALERTS
       ========================================================= */

    .course-page .alert {
        border-radius: 8px;
        border: 1px solid transparent;
        font-size: 13px;
    }

    .course-page .alert-success {
        color: #0a3d63;
        background: #eef7fc;
        border-color: #a9d6ef;
    }

    .course-page .alert-danger {
        color: #991b1b;
        background: #fef2f2;
        border-color: #fecaca;
    }

    /* =========================================================
       TOOLBAR
       ========================================================= */

    .course-toolbar {
        margin-bottom: 22px;
        padding: 18px 20px 14px;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        box-shadow: 0 1px 3px rgba(15, 23, 42, .04);
    }

    .course-filter-label {
        display: block;
        margin-bottom: 6px;
        color: var(--text-secondary);
        font-size: 12px;
        font-weight: 600;
    }

    .course-filter-label i {
        width: 14px;
        color: var(--green-dark);
        opacity: .85;
    }

    .course-toolbar .form-control,
    .course-toolbar .custom-select {
        height: 40px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        color: var(--text);
        background-color: #fff;
        font-size: 13px;
        box-shadow: none;
    }

    .course-toolbar .form-control::placeholder {
        color: #9ca3af;
    }

    .course-toolbar .form-control:focus,
    .course-toolbar .custom-select:focus {
        border-color: var(--green);
        box-shadow: 0 0 0 3px rgba(5, 104, 160, .15);
    }

    .course-toolbar.course-controls { padding: 12px 16px; margin-bottom: 10px; box-shadow: none; }
    .course-controls-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .course-query { position: relative; flex: 1 1 260px; min-width: 0; }
    .course-query > i { position: absolute; top: 50%; left: 14px; transform: translateY(-50%); color: #64748b; }
    .course-query #courseSearchInput { padding-left: 38px; border-radius: 9px; height: 40px; }
    #courseFiltersButton { display: flex; align-items: center; gap: 8px; height: 40px; border: 1px solid #dbe3ed; border-radius: 8px; font-size: 14px; color: #334155; }
    #courseFiltersButton[aria-expanded="true"], #courseFiltersButton:hover { color: #0568a0; background: #eef8ff; }
    #courseFilterOptions { display: grid; grid-template-columns: repeat(auto-fit,minmax(min(100%,190px),1fr)); gap: 12px; padding-top: 12px; }
    #courseFilterOptions[hidden] { display: none; }
    @media (max-width: 650px) {
        .course-query { flex-basis: 100%; }
        .course-controls-row .course-view-switch { margin-left: auto; }
        #courseResultCount { order: 3; flex-basis: 100%; }
    }

    #courseResultCount {
        color: var(--muted);
        font-size: 12.5px;
        font-weight: 500;
    }

    /* =========================================================
       COURSE CARD
       ========================================================= */

    #courseCardGrid {
        margin-right: -10px;
        margin-left: -10px;
    }

    #courseCardGrid > [data-course-card] {
        padding-right: 10px;
        padding-left: 10px;
        margin-bottom: 20px;
    }

    .course-card {
        display: flex;
        flex-direction: column;
        height: 100%;
        overflow: hidden;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        box-shadow: 0 1px 3px rgba(15, 23, 42, .045);
        transition: box-shadow .18s ease, transform .18s ease;
    }

    .course-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 7px 18px rgba(15, 23, 42, .08);
    }

    /* =========================================================
       COURSE THUMBNAIL
       ========================================================= */

    .course-thumb {
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        flex: 0 0 auto;
        width: 100%;
        height: 132px;
        padding: 12px;
        box-sizing: border-box;
        overflow: hidden;
        color: #fff;
    }

    .course-thumb-image {
        position: absolute;
        inset: 0;
        z-index: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .course-thumb.has-image::before {
        content: "";
        position: absolute;
        inset: 0;
        z-index: 1;
        background: linear-gradient(90deg, rgba(15, 23, 42, .55), rgba(15, 23, 42, .08));
    }

    .course-thumb.has-image::after {
        display: none;
    }

    .course-thumb-green {
        background: linear-gradient(135deg, #1584c4, #0c1e5b);
    }

    .course-thumb-teal {
        background: linear-gradient(135deg, #0ea5e9, #0369a1);
    }

    .course-thumb-blue {
        background: linear-gradient(135deg, #1584c4, #0568a0);
    }

    .course-thumb-emerald {
        background: linear-gradient(135deg, #6366f1, #312e81);
    }

    .course-thumb-sage {
        background: linear-gradient(135deg, #3b82f6, #1e3a8a);
    }

    .course-thumb-darkgreen {
        background: linear-gradient(135deg, #475569, #0f172a);
    }

    .course-thumb::after {
        content: "";
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at 85% 120%, rgba(255,255,255,.16), transparent 55%);
        pointer-events: none;
    }

    .course-thumb-top {
        position: relative;
        z-index: 2;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 8px;
    }

    .course-thumb-code {
        max-width: 55%;
        padding: 4px 9px;
        overflow: hidden;
        border-radius: 20px;
        background: rgba(15,23,42,.28);
        backdrop-filter: blur(4px);
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: .03em;
        white-space: nowrap;
        text-overflow: ellipsis;
    }

    .course-thumb-code:empty {
        display: none;
    }

    .course-status-badge {
        max-width: 62%;
        padding: 4px 8px;
        border-radius: 20px;
        background: rgba(255,255,255,.95) !important;
        font-size: 11px;
        font-weight: 600;
        line-height: 1.4;
        white-space: normal;
        box-shadow: 0 1px 3px rgba(15,23,42,.15);
    }

    .course-status-badge.badge-success {
        color: #0a3d63;
    }

    .course-status-badge.badge-warning {
        color: #92400e;
    }

    .course-status-badge.badge-secondary {
        color: #4b5563;
    }

    .course-status-badge.badge-info {
        color: #075985;
    }

    .course-thumb-initials {
        position: relative;
        z-index: 2;
        align-self: flex-start;
        font-size: 34px;
        font-weight: 700;
        line-height: 1;
        letter-spacing: .02em;
        color: rgba(255,255,255,.92);
        text-shadow: 0 2px 10px rgba(0,0,0,.15);
    }

    .course-thumb.has-image .course-thumb-initials {
        display: none;
    }

    .course-thumb-icon {
        position: absolute;
        right: 5px;
        bottom: -18px;
        z-index: 1;
        font-size: 90px;
        color: #fff;
        opacity: .10;
    }

    /* =========================================================
       CARD CONTENT
       ========================================================= */

    .course-card-body {
        display: flex;
        flex: 1;
        flex-direction: column;
        padding: 16px 16px 0;
    }

    .course-card-title {
        display: -webkit-box;
        min-height: 48px;
        margin: 0 0 10px;
        overflow: hidden;
        color: var(--text);
        font-family: var(--app-font);
        font-size: 16px;
        font-weight: 600;
        line-height: 1.5;
        overflow-wrap: anywhere;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        line-clamp: 2;
    }

    /* =========================================================
       COURSE META
       ========================================================= */

    .course-card-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 12px;
    }

    .course-meta-item {
        display: inline-flex;
        align-items: center;
        max-width: 100%;
        min-width: 0;
        padding: 4px 8px;
        border-radius: 5px;
        background: #f1f5f9;
        color: var(--text-secondary);
        font-size: 12px;
    }

    .course-meta-item i {
        margin-right: 5px;
        color: var(--green-dark);
        font-size: 10px;
    }

    .course-meta-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* =========================================================
       TEACHER
       ========================================================= */

    .course-card-teacher {
        display: flex;
        align-items: center;
        min-width: 0;
        gap: 8px;
        margin-bottom: 10px;
    }

    .course-teacher-avatars {
        display: inline-flex;
        flex: 0 0 auto;
    }

    .course-teacher-avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border: 2px solid #fff;
        border-radius: 50%;
        background: var(--green-light);
        color: var(--green-deep);
        font-size: 11px;
        font-weight: 700;
    }

    .course-teacher-avatar + .course-teacher-avatar {
        margin-left: -7px;
    }

    .course-teacher-avatar-empty {
        border-color: var(--border);
        background: #f9fafb;
        color: var(--muted);
    }

    .course-teacher-names {
        min-width: 0;
        overflow: hidden;
        color: var(--text-secondary);
        font-size: 13px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .course-teacher-names.is-empty {
        color: var(--muted);
    }

    /* =========================================================
       DESCRIPTION
       ========================================================= */

    .course-card-description {
        display: -webkit-box;
        min-height: 54px;
        margin: 0 0 10px;
        overflow: hidden;
        color: var(--muted);
        font-size: 13px;
        line-height: 1.7;
        overflow-wrap: anywhere;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 3;
        line-clamp: 3;
    }

    /* =========================================================
       STATS
       ========================================================= */

    .course-card-stats {
        display: flex;
        flex-wrap: wrap;
        gap: 10px 18px;
        margin-top: auto;
        padding: 10px 0 14px;
        color: var(--muted);
        font-size: 13px;
    }

    .course-card-stats { align-items: center; }
    .course-card-stats a.course-stat {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 7px 10px;
        border-radius: 8px;
        background: #eff8ff;
        color: #045280;
    }
    .course-card-stats a.course-stat:hover,
    .course-card-stats a.course-stat:focus-visible {
        background: #dbefff;
        text-decoration: underline;
    }
    .course-card-stats a.course-stat i,
    .course-card-stats a.course-stat strong { color: inherit; margin: 0; }
    .course-stat .fa-chevron-right { font-size: 10px; }

    .course-stat i {
        margin-right: 4px;
        color: var(--green-dark);
    }

    .course-stat strong {
        color: var(--text);
        font-weight: 600;
    }

    /* =========================================================
       CARD ACTIONS
       ========================================================= */

    .course-card-actions {
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 9px 10px;
        border-top: 1px solid #eef2f6;
        background: #fff;
    }

    .course-card-actions form {
        display: flex;
        margin: 0;
    }

    .course-card-actions .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 34px;
        border-radius: 6px;
        font-size: 12px;
        transition: all .15s ease;
    }

    .course-page a:focus-visible,
    .course-page button:focus-visible,
    .course-page input:focus-visible,
    .course-page select:focus-visible {
        outline: 2px solid var(--green-dark);
        outline-offset: 2px;
    }

    .course-card-actions-browse .course-action-browse {
        flex: 1;
        justify-content: space-between;
        min-height: 40px;
        padding: 0 14px;
        border: 0;
        border-radius: 6px;
        background: var(--green);
        color: #fff;
        font-size: 13px;
        font-weight: 600;
    }

    .course-card-actions-browse .course-action-browse:hover {
        background: var(--green-dark);
        color: #fff;
    }

    .course-action-primary {
        flex: 1;
        min-width: 0;
        padding: 0 10px;
        border: 0;
        background: var(--green);
        font-weight: 600;
    }

    .course-action-primary:hover {
        background: var(--green-dark);
    }

    .course-action-icon {
        flex: 0 0 34px;
        width: 34px;
        padding: 0;
    }

    .course-card-actions .btn-outline-primary {
        color: #64748b;
        border-color: #e2e8f0;
        background: #fff;
    }

    .course-card-actions .btn-outline-primary:hover {
        color: #0568a0;
        border-color: #0568a0;
        background: #eef7fc;
    }

    .course-card-actions .btn-outline-info {
        color: #64748b;
        border-color: #e2e8f0;
        background: #fff;
    }

    .course-card-actions .btn-outline-info:hover {
        color: #0284c7;
        border-color: #0284c7;
        background: #f0f9ff;
    }

    .course-card-actions .btn-outline-success {
        color: #64748b;
        border-color: #e2e8f0;
        background: #fff;
    }

    .course-card-actions .btn-outline-success:hover {
        color: #0568a0;
        border-color: #0568a0;
        background: #eef7fc;
    }

    .course-card-actions .btn-outline-danger {
        color: #64748b;
        border-color: #e2e8f0;
        background: #fff;
    }

    .course-card-actions .btn-outline-danger:hover {
        color: #dc2626;
        border-color: #dc2626;
        background: #fef2f2;
    }

    /* =========================================================
       EMPTY STATE
       ========================================================= */

    .course-empty-state {
        padding: 55px 20px;
        text-align: center;
    }

    .course-empty-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 64px;
        height: 64px;
        margin-bottom: 15px;
        border-radius: 50%;
        background: var(--green-soft);
        color: var(--green-dark);
        font-size: 22px;
    }

    .course-empty-state h2,
    .course-no-results h2 {
        color: var(--text);
    }

    .course-empty-state p,
    .course-no-results p {
        color: var(--muted);
        font-size: 13px;
    }

    .course-empty-state .btn,
    .course-no-results .btn {
        border-radius: 7px;
        font-size: 13px;
    }

    /* =========================================================
       NO RESULTS
       ========================================================= */

    .course-no-results {
        margin-bottom: 20px;
        padding: 45px 20px;
        text-align: center;
        background: var(--surface);
        border: 1px dashed #d1d5db;
        border-radius: var(--radius);
    }

    /* =========================================================
       PAGINATION
       ========================================================= */

    .course-pager {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        margin: 8px 0 25px;
    }

    .course-page-numbers {
        display: inline-flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 5px;
    }

    .course-page-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 36px;
        height: 36px;
        padding: 0 9px;
        border: 1px solid var(--border);
        border-radius: 7px;
        background: #fff;
        color: var(--text-secondary);
        font-size: 12px;
        font-weight: 500;
    }

    .course-page-btn:hover:not(:disabled):not(.is-active) {
        border-color: #a9d6ef;
        color: var(--green-dark);
        background: var(--green-soft);
    }

    .course-page-btn.is-active {
        border-color: var(--green);
        background: var(--green);
        color: #fff;
    }

    .course-page-btn:disabled {
        opacity: .4;
        cursor: not-allowed;
    }

    /* =========================================================
       RESPONSIVE
       ========================================================= */

    @media (max-width: 767.98px) {
        .course-toolbar {
            padding: 15px;
        }

        .course-card:hover {
            transform: none;
        }

        .course-card-actions .btn {
            height: 38px;
        }

        .course-action-icon {
            flex-basis: 38px;
            width: 38px;
        }
    }

    @media (max-width: 575.98px) {
        .course-toolbar {
            border-radius: 8px;
        }

        .course-thumb {
            height: 125px;
        }

        .course-card-body {
            padding: 14px 14px 0;
        }

        .course-card-actions {
            gap: 4px;
            padding: 8px;
        }

        .course-action-primary {
            padding: 0 7px;
        }

        .course-card-actions .btn {
            font-size: 11px;
        }
    }

    @media (max-width: 380px) {
        .course-card-actions {
            flex-wrap: wrap;
        }

        .course-action-primary {
            flex: 1 1 100%;
        }

        .course-action-icon {
            flex: 1 1 0;
            width: auto;
        }

        .course-card-actions form {
            flex: 1 1 0;
        }

        .course-card-actions form .btn {
            width: 100%;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .course-card {
            transition: none;
        }

        .course-card:hover {
            transform: none;
        }
    }
    .course-card-actions .course-more {
        display: none;
        width: 36px;
        color: #475569;
        background: #fff;
        border: 1px solid #dbe3ed;
    }
    .course-more:hover, .course-more:focus-visible { background: #eef6ff; color: #0568a0; }
    .course-menu { display: contents; }
    @supports selector(:popover-open) {
        .course-card-actions .course-more:has(+ .course-menu .course-action-icon) { display: inline-flex; }
        .course-card-actions .course-action-primary { flex: 1 1 auto; }
        .course-menu { display: none; }
        .course-menu:popover-open {
            display: block;
            position: fixed;
            inset: auto;
            margin: 0;
            width: min(300px, 94vw);
            padding: 6px;
            overflow-y: auto;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 10px 32px #0f172a24;
        }
        .course-card-actions .course-menu .btn.course-action-icon {
            justify-content: flex-start;
            gap: 10px;
            width: 100%;
            height: auto;
            min-height: 40px;
            padding: 8px 10px;
            white-space: normal;
            text-align: left;
            font-size: 13px;
            color: #334155;
            border: none;
            background: transparent;
            box-shadow: none;
        }
        .course-menu .course-action-icon i { width: 18px; text-align: center; }
        .course-menu .course-action-icon::after { content: attr(title); }
        .course-card-actions .course-menu .btn.course-action-icon:hover { background: #eff6ff; }
        .course-card-actions .course-menu [type="submit"].btn-outline-danger.course-action-icon { color: #be123c; }
    }
    .course-view-switch { display: inline-flex; padding: 3px; background: #f1f5f9; border-radius: 9px; }
    .course-view-switch button { border: 0; border-radius: 6px; background: transparent; color: #64748b; width: 40px; height: 34px; }
    .course-view-switch button[aria-pressed="true"] { background: white; color: #0568a0; box-shadow: 0 1px 4px #16385722; }
    .course-list-head, .course-list-code { display: none; }
    .course-heading { display: contents; }
    #courseCardGrid.is-list {
        --columns: 54px minmax(180px, 1.5fr) minmax(135px, 1fr) minmax(130px, 1fr) 135px 164px;
        display: block;
        margin: 0;
        container-type: inline-size;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 0 0 1px #e2e8f0;
    }
    .is-list .course-list-head, #courseCardGrid.is-list .course-card {
        display: grid;
        grid-template-columns: var(--columns);
        align-items: center;
        gap: 14px;
        padding: 16px;
    }
    .is-list .course-list-head { background: #f8fafc; color: #475569; font-size: 13px; font-weight: 600; }
    .course-list-head span:first-child { grid-column: span 2; }
    #courseCardGrid.is-list [data-course-card] { max-width: 100%; padding: 0; margin: 0; }
    #courseCardGrid.is-list .course-card { border: 0; border-top: 1px solid #e8edf3; border-radius: 0; box-shadow: none; transform: none; }
    .is-list .course-card:hover { background: #f9fcff; }
    .is-list .course-thumb { width: 54px; height: 50px; border-radius: 8px; padding: 0; justify-content: center; }
    .is-list .course-thumb-initials { font-size: 18px; align-self: center; }
    .is-list .course-thumb-top, .is-list .course-card-description { display: none; }
    .is-list .course-card-body { display: contents; }
    .is-list .course-heading { display: block; min-width: 0; overflow-wrap: anywhere; }
    .is-list .course-list-code { display: block; color: #64748b; font-size: 12px; margin-top: 4px; }
    .is-list .course-card-title { display: block; margin: 0; min-height: 0; height: auto; font-size: 15px; }
    .is-list .course-card-meta, .is-list .course-card-teacher, .is-list .course-card-stats { margin: 0; padding: 0; min-width: 0; gap: 5px; }
    .is-list .course-card-stats a.course-stat { padding: 4px 7px; font-size: 12px; }
    #courseCardGrid.is-list .course-card-actions { display: flex; flex-wrap: wrap; padding: 0; border: 0; background: transparent; }
    @container (max-width: 960px) {
        .is-list .course-list-head { display: none; }
        #courseCardGrid.is-list .course-card { grid-template-columns: 54px minmax(0, 1fr); gap: 9px 12px; }
        .is-list .course-card-meta, .is-list .course-card-teacher { grid-column: 2; }
        .is-list .course-card-stats, .is-list .course-card-actions { grid-column: 1 / -1; }
    }
</style>

<div class="lms-page course-page">
    @include('partials.lms.head', [
        'icon' => 'fa-book-open',
        'title' => __('វគ្គសិក្សា'),
        'subtitle' => __('គ្រប់គ្រងវគ្គសិក្សា គ្រូបង្រៀន និងមេរៀន (Courses)'),
    ])

    {{-- =========================================================
         VALIDATION ERROR
         ========================================================= --}}
    @if ($errors->count() > 1)

        <div
            class="alert alert-danger alert-dismissible fade show"
            role="alert"
        >

            <i
                class="fas fa-exclamation-triangle mr-2"
                aria-hidden="true"
            ></i>

            {{ __('សូមពិនិត្យព័ត៌មានខាងក្រោមម្តងទៀត។') }}

            <ul class="mb-0 pl-4 mt-2">

                @foreach ($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

            <button
                type="button"
                class="close"
                data-dismiss="alert"
                aria-label="Close"
            >
                <span aria-hidden="true">&times;</span>
            </button>

        </div>

    @endif

    @auth
        @php
            $approvalTabs = ['' => ['label' => __('ទាំងអស់'), 'icon' => 'fa-th-large']]
                + \App\Models\Course::APPROVAL_STATUSES
                + ['archived' => ['label' => __('បណ្ណសារ'), 'icon' => 'fa-archive']];
            $currentApproval = isset($approvalTabs[$approval ?? '']) ? ($approval ?? '') : '';
        @endphp
        <nav class="course-approval-tabs" aria-label="{{ __('ស្ថានភាពអនុម័ត') }}">
            @foreach($approvalTabs as $key => $tab)
                <a href="{{ route('courses.index', $key ? ['approval' => $key] : []) }}"
                   @if($currentApproval === $key) aria-current="page" @endif
                   class="{{ $currentApproval === $key ? 'active' : '' }} {{ $key === 'pending' ? 'attention' : '' }}">
                    <i class="fas {{ $tab['icon'] }}" aria-hidden="true"></i> {{ __($tab['label']) }}
                    @if(isset($approvalCounts[$key]))<span class="count">{{ $approvalCounts[$key] }}</span>@endif
                </a>
            @endforeach
        </nav>
    @endauth

    <div class="lms-stats">
        @foreach($courseSummary as $item)
            <div class="lms-stat {{ $item['tint'] }}">
                <span class="ico"><i class="fas {{ $item['icon'] }}" aria-hidden="true"></i></span>
                <div class="label">{{ $item['label'] }}</div>
                <div class="value">{{ number_format($item['value']) }}</div>
            </div>
        @endforeach
    </div>

    @if($courses->isEmpty())
        <div class="lms-card lms-empty">
            <i class="fas fa-book-open" aria-hidden="true"></i>
            @if(!empty($currentApproval))
                <p>{{ __('គ្មានវគ្គសិក្សាក្នុងស្ថានភាពនេះ។') }}</p>
                <a class="btn-lms-soft" href="{{ route('courses.index') }}">{{ __('មើលទាំងអស់') }}</a>
            @else
                <p>{{ __('មិនទាន់មានវគ្គសិក្សា។') }}</p>
                @auth
                    @perm('courses.create')
                        <a class="btn-lms" href="{{ route('courses.create') }}">{{ __('បង្កើតវគ្គសិក្សា') }}</a>
                    @endperm
                @else
                    <a class="btn-lms" href="{{ route('login') }}">{{ __('ចូលប្រើប្រាស់') }}</a>
                @endauth
            @endif
        </div>
    @else
        <div class="course-toolbar course-controls">
            <div class="course-catalogue-head">
                <h2><i class="fas fa-list text-primary" aria-hidden="true"></i> {{ __('បញ្ជីវគ្គសិក្សា') }}</h2>
                @auth
                    @perm('courses.create')
                        <a class="btn-lms" href="{{ route('courses.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> {{ __('បង្កើតវគ្គសិក្សា') }}</a>
                    @endperm
                @endauth
            </div>
            <div class="course-controls-row">
                <div class="course-query">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" id="courseSearchInput" class="form-control" autocomplete="off"
                           aria-label="{{ __('ស្វែងរកវគ្គសិក្សា') }}" placeholder="{{ __('ស្វែងរកតាមឈ្មោះវគ្គ កូដ គ្រូ ឬប្រភេទ…') }}">
                </div>
                <button type="button" id="clearCourseFilters" class="btn-lms-soft" hidden>{{ __('សម្អាត') }}</button>
                <span id="courseResultCount" aria-live="polite"></span>
                <button type="button" id="courseFiltersButton" class="btn" aria-expanded="false" aria-controls="courseFilterOptions">
                    <i class="fas fa-sliders-h" aria-hidden="true"></i> {{ __('តម្រង') }}
                    <span id="courseFilterCount" class="badge badge-primary"></span>
                </button>
                <div class="course-view-switch" role="group" aria-label="{{ __('ទម្រង់បង្ហាញវគ្គសិក្សា') }}">
                    <button type="button" data-course-view="grid" aria-pressed="true" aria-label="{{ __('ទម្រង់កាត') }}" title="{{ __('ទម្រង់កាត (Grid)') }}"><i class="fas fa-th-large" aria-hidden="true"></i></button>
                    <button type="button" data-course-view="list" aria-pressed="false" aria-label="{{ __('ទម្រង់បញ្ជី') }}" title="{{ __('ទម្រង់បញ្ជី (List)') }}"><i class="fas fa-list-ul" aria-hidden="true"></i></button>
                </div>
            </div>
            <div id="courseFilterOptions" hidden>

                {{-- Category --}}
                <div>

                    <label
                        class="course-filter-label"
                        for="courseCategoryFilter"
                    >
                        <i class="fas fa-tags mr-1" aria-hidden="true"></i>
                        {{ __('ប្រភេទ') }}
                    </label>

                    <select
                        id="courseCategoryFilter"
                        class="custom-select"
                    >

                        <option value="">
                            {{ __('ទាំងអស់') }}
                        </option>

                        @foreach ($categoryOptions as $category)

                            <option value="{{ $category->course_category_id }}">
                                {{ $category->category_name }}
                            </option>

                        @endforeach

                    </select>

                </div>


                {{-- Status --}}
                <div>

                    <label
                        class="course-filter-label"
                        for="courseStatusFilter"
                    >
                        <i class="fas fa-toggle-on mr-1" aria-hidden="true"></i>
                        {{ __('ស្ថានភាព') }}
                    </label>

                    <select
                        id="courseStatusFilter"
                        class="custom-select"
                    >

                        <option value="">
                            {{ __('ទាំងអស់') }}
                        </option>

                        @foreach ($statusOptions as $statusOption)

                            <option value="{{ strtolower($statusOption) }}">
                                {{ $courseStatus($statusOption)['label'] }}
                            </option>

                        @endforeach

                    </select>

                </div>


                {{-- Sort --}}
                <div>

                    <label
                        class="course-filter-label"
                        for="courseSort"
                    >
                        <i class="fas fa-sort mr-1" aria-hidden="true"></i>
                        {{ __('តម្រៀប') }}
                    </label>

                    <select
                        id="courseSort"
                        class="custom-select"
                    >

                        <option value="newest">
                            {{ __('ថ្មីបំផុត') }}
                        </option>

                        <option value="name">
                            {{ __('ឈ្មោះ A → Z') }}
                        </option>

                        <option value="code">
                            {{ __('កូដ') }}
                        </option>

                        <option value="enrollments">
                            {{ __('ចុះឈ្មោះច្រើន') }}
                        </option>

                        <option value="lessons">
                            {{ __('មេរៀនច្រើន') }}
                        </option>

                    </select>

                </div>


                {{-- Page Size --}}
                <div>

                    <label
                        class="course-filter-label"
                        for="coursePageSize"
                    >
                        <i class="fas fa-th-large mr-1" aria-hidden="true"></i>
                        {{ __('បង្ហាញ') }}
                    </label>

                    <select
                        id="coursePageSize"
                        class="custom-select"
                    >

                        <option value="6">6</option>
                        <option value="9" selected>9</option>
                        <option value="12">12</option>
                        <option value="24">24</option>
                        <option value="all">{{ __('ទាំងអស់') }}</option>

                    </select>

                </div>

            </div>

        </div>


        {{-- =====================================================
             COURSE CARDS
             ===================================================== --}}
        <div class="row" id="courseCardGrid">
            <div class="course-list-head" aria-hidden="true">
                <span>{{ __('វគ្គសិក្សា') }}</span><span>{{ __('ប្រភេទ') }}</span><span>{{ __('គ្រូបង្រៀន') }}</span><span>{{ __('និស្សិត / មេរៀន') }}</span><span>{{ __('សកម្មភាព') }}</span>
            </div>

            @foreach ($courses as $course)

                @php

                    $courseTeachers = $courseTeacherNames($course);

                    $enrollments = $courseEnrollmentCount($course);

                    $lessonTotal = $course->lessons_count ?? $course->lessons->count();

                    $courseStatusStyle = $courseStatus($course->visibility);

                    $categoryName = $course->category?->category_name;

                    $departmentName = $course->department?->department_name;

                    $searchIndex = \Illuminate\Support\Str::lower(
                        trim(
                            implode(
                                ' ',
                                array_filter([
                                    $course->course_name,
                                    $course->course_code,
                                    $categoryName,
                                    $departmentName,
                                    $courseTeachers->implode(' '),
                                ])
                            )
                        )
                    );

                @endphp


                <div
                    class="col-xl-4 col-md-6"
                    data-course-card
                    data-search="{{ $searchIndex }}"
                    data-category="{{ $course->course_category_id }}"
                    data-status="{{ strtolower(trim((string) $course->visibility)) }}"
                    data-order="{{ (int) $course->course_id }}"
                    data-name="{{ \Illuminate\Support\Str::lower((string) $course->course_name) }}"
                    data-code="{{ \Illuminate\Support\Str::lower((string) $course->course_code) }}"
                    data-enrollments="{{ $enrollments }}"
                    data-lessons="{{ $lessonTotal }}"
                >

                    <article class="course-card">

                        {{-- Course Thumbnail --}}
                        <div class="course-thumb {{ $courseThumbnail($course) }} {{ $course->thumbnail_url ? 'has-image' : '' }}">

                            @if ($course->thumbnail_url)
                                <img
                                    class="course-thumb-image"
                                    src="{{ $course->thumbnail_url }}"
                                    alt=""
                                    loading="lazy"
                                    aria-hidden="true"
                                >
                            @endif

                            <div class="course-thumb-top">

                                <span class="course-thumb-code">
                                    {{ $course->course_code }}
                                </span>

                                <span class="badge {{ $courseStatusStyle['badge'] }} course-status-badge">

                                    <i
                                        class="fas {{ $courseStatusStyle['icon'] }} mr-1"
                                        aria-hidden="true"
                                    ></i>

                                    {{ $courseStatusStyle['label'] }}

                                </span>

                            </div>

                            <span
                                class="course-thumb-initials"
                                aria-hidden="true"
                            >
                                {{ $initialsOf($course->course_name) }}
                            </span>

                        </div>


                        {{-- Card Body --}}
                        <div class="course-card-body">

                            <div class="course-heading">
                            <h3
                                class="course-card-title"
                                title="{{ $course->course_name }}"
                            >
                                {{ $course->course_name }}
                            </h3>
                            @if ($course->archived_at)
                                <span class="badge badge-secondary" title="Archived {{ $course->archived_at->format('d/m/Y') }}"><i class="fas fa-archive mr-1" aria-hidden="true"></i>{{ __('បណ្ណសារ (Archived)') }}</span>
                            @endif
                            @auth
                            @unless ($course->isApproved())
                                @php $ai = $course->approvalInfo(); @endphp
                                <span class="badge badge-{{ $ai['class'] }}" title="{{ $ai['en'] }}"><i class="fas {{ $ai['icon'] }} mr-1" aria-hidden="true"></i>{{ __($ai['label']) }}</span>
                                @if ($course->approval_status === 'rejected' && $course->review_note)
                                    <div class="course-review-note"><i class="fas fa-comment-dots mr-1" aria-hidden="true"></i>{{ \Illuminate\Support\Str::limit($course->review_note, 140) }}</div>
                                @endif
                            @endunless
                            @endauth


                            <span class="course-list-code">{{ $course->course_code }} · {{ $courseStatusStyle['label'] }}</span>
                            </div>

                            {{-- Category / Department --}}
                            <div class="course-card-meta">

                                <span
                                    class="course-meta-item"
                                    title="{{ $categoryName ?: '—' }}"
                                >
                                    <i
                                        class="fas fa-tags"
                                        aria-hidden="true"
                                    ></i>

                                    <span class="course-meta-text">
                                        {{ $categoryName ?: '—' }}
                                    </span>
                                </span>


                                @if ($departmentName)
                                <span
                                    class="course-meta-item"
                                    title="{{ $departmentName }}"
                                >
                                    <i
                                        class="fas fa-building"
                                        aria-hidden="true"
                                    ></i>

                                    <span class="course-meta-text">
                                        {{ $departmentName }}
                                    </span>
                                </span>
                                @endif

                            </div>


                            {{-- Teacher --}}
                            <div class="course-card-teacher">

                                <span class="course-teacher-avatars">

                                    @forelse ($courseTeachers->take(3) as $courseTeacherName)

                                        <span
                                            class="course-teacher-avatar"
                                            title="{{ $courseTeacherName }}"
                                        >
                                            {{ $initialsOf($courseTeacherName) }}
                                        </span>

                                    @empty

                                        <span
                                            class="course-teacher-avatar course-teacher-avatar-empty"
                                            title="{{ __('មិនទាន់ចាត់តាំងគ្រូ') }}"
                                        >
                                            <i
                                                class="fas fa-user-slash"
                                                aria-hidden="true"
                                            ></i>
                                        </span>

                                    @endforelse

                                </span>

                                <span
                                    class="course-teacher-names {{ $courseTeachers->isEmpty() ? 'is-empty' : '' }}"
                                    title="{{ $courseTeachers->implode(', ') }}"
                                >

                                    {{ $courseTeachers->isNotEmpty()
                                        ? $courseTeachers->implode(', ')
                                        : __('មិនទាន់ចាត់តាំងគ្រូ')
                                    }}

                                </span>

                            </div>


                            {{-- Description --}}
                            @if(filled($course->description))
                                <p class="course-card-description">{{ \Illuminate\Support\Str::limit($course->description, 110) }}</p>
                            @endif


                            {{-- Statistics --}}
                            <div class="course-card-stats">

                                @perm('students.view')
                                    <a class="course-stat" href="{{ route('students.index', ['course_id' => $course->course_id]) }}"
                                       aria-label="{{ __('មើលនិស្សិត') }} {{ number_format($enrollments) }} {{ __('នាក់ ក្នុងវគ្គ') }} {{ $course->course_name }}">
                                        <i class="fas fa-users" aria-hidden="true"></i>
                                        <strong>{{ number_format($enrollments) }}</strong> {{ __('និស្សិត') }}
                                        <i class="fas fa-chevron-right" aria-hidden="true"></i>
                                    </a>
                                @else
                                    <span class="course-stat"><i class="fas fa-users" aria-hidden="true"></i> {{ number_format($enrollments) }} {{ __('និស្សិត') }}</span>
                                @endperm

                                @perm('chapters.view')
                                    <a class="course-stat" href="{{ route('courses.modules.index', $course) }}"
                                       aria-label="{{ __('មើលមេរៀនក្នុងវគ្គ') }} {{ $course->course_name }}">
                                        <i class="fas fa-play-circle" aria-hidden="true"></i>
                                        <strong>{{ number_format($lessonTotal) }}</strong> {{ __('មេរៀន') }}
                                        <i class="fas fa-chevron-right" aria-hidden="true"></i>
                                    </a>
                                @else
                                    <span class="course-stat"><i class="fas fa-play-circle" aria-hidden="true"></i> {{ number_format($lessonTotal) }} {{ __('មេរៀន') }}</span>
                                @endperm
                            </div>

                        </div>


                        {{-- =================================================
                             ACTIONS
                             ================================================= --}}
                        @auth

                            <div class="course-card-actions">

                                {{-- View --}}
                                @perm('chapters.view')
                                <a
                                    href="{{ route('courses.modules.index', $course) }}"
                                    class="btn btn-sm btn-primary course-action-primary"
                                    title="{{ __('មើលមាតិកាវគ្គសិក្សា') }}"
                                >
                                    <i
                                        class="fas fa-eye"
                                        aria-hidden="true"
                                    ></i>

                                    {{ __('មើល') }}

                                </a>
                                @endperm


                                <button type="button" class="btn course-more" popovertarget="course-menu-{{ $course->course_id }}"
                                        title="{{ __('សកម្មភាពផ្សេងទៀត') }}" aria-label="{{ __('សកម្មភាពផ្សេងទៀត') }} · {{ $course->course_name }}">
                                    <i class="fas fa-ellipsis-v" aria-hidden="true"></i>
                                </button>
                                <div class="course-menu" id="course-menu-{{ $course->course_id }}" popover="auto">
                                {{-- Edit --}}
                                @perm('courses.update')
                                <a
                                    href="{{ route('courses.edit', $course) }}"
                                    class="btn btn-sm btn-outline-primary course-action-icon"
                                    title="{{ __('កែប្រែវគ្គសិក្សា') }}"
                                    aria-label="Edit course"
                                >
                                    <i
                                        class="fas fa-edit"
                                        aria-hidden="true"
                                    ></i>
                                </a>
                                @endperm


                                {{-- Assign Teacher --}}
                                @if ($canAssignTeacher)
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-info course-action-icon btn-assign-teacher"
                                    data-course-id="{{ $course->course_id }}"
                                    title="{{ __('ចាត់តាំងគ្រូ') }}"
                                    aria-label="Assign teacher"
                                >
                                    <i
                                        class="fas fa-chalkboard-teacher"
                                        aria-hidden="true"
                                    ></i>
                                </button>
                                @endif


                                {{-- Enroll Student --}}
                                @if ($canEnroll)
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-success course-action-icon btn-enroll-student"
                                    data-course-id="{{ $course->course_id }}"
                                    title="{{ __('ចុះឈ្មោះសិស្ស') }}"
                                    aria-label="Enroll student"
                                >
                                    <i
                                        class="fas fa-user-plus"
                                        aria-hidden="true"
                                    ></i>
                                </button>
                                @endif


                                {{-- Approval workflow: teacher submits; reviewer approves (with visibility) or sends back with a reason --}}
                                @if ($course->canBeSubmitted())
                                    @perm('courses.update')
                                    <form action="{{ route('courses.submit', $course) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary course-action-icon" title="{{ __('ស្នើសុំអនុម័ត (Submit for review)') }}" aria-label="Submit course for review">
                                            <i class="fas fa-paper-plane" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                    @endperm
                                @endif
                                @perm('courses.publish')
                                @unless ($course->archived_at)
                                    @if (! $course->isApproved() || $course->visibility === 'private')
                                        <button type="button" class="btn btn-sm btn-success course-action-icon" title="{{ __('អនុម័ត (Approve)') }}" aria-label="Approve course"
                                            data-toggle="modal" data-target="#courseReviewModal" data-mode="approve" data-action="{{ route('courses.approve', $course) }}"
                                            data-course="{{ $course->course_code }} — {{ $course->course_name }}" data-visibility="{{ $course->visibility === 'private' ? 'public' : $course->visibility }}">
                                            <i class="fas fa-check" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                    @if ($course->approval_status !== 'rejected')
                                        <button type="button" class="btn btn-sm btn-outline-danger course-action-icon" title="{{ __('បដិសេធ / ស្នើឱ្យកែ (Request changes)') }}" aria-label="Reject course"
                                            data-toggle="modal" data-target="#courseReviewModal" data-mode="reject" data-action="{{ route('courses.reject', $course) }}"
                                            data-course="{{ $course->course_code }} — {{ $course->course_name }}">
                                            <i class="fas fa-undo-alt" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                @endunless
                                @endperm

                                {{-- Archive / restore: keeps all history, closes the course for enrolment --}}
                                @perm('courses.archive')
                                <form action="{{ route($course->archived_at ? 'courses.restore' : 'courses.archive', $course) }}" method="POST" class="d-inline"
                                    data-confirm="{{ $course->archived_at ? __('ស្ដារវគ្គសិក្សានេះវិញ?') : __('រក្សាទុកវគ្គសិក្សានេះក្នុងបណ្ណសារ? វានឹងបាត់ពីកាតាឡុក ហើយបិទការចុះឈ្មោះ។ ប្រវត្តិសិក្សានៅដដែល។') }}"
                                    onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $course->archived_at ? 'btn-outline-success' : 'btn-outline-secondary' }} course-action-icon"
                                        title="{{ $course->archived_at ? __('ស្ដារវិញ (Restore)') : __('រក្សាទុកក្នុងបណ្ណសារ (Archive)') }}" aria-label="{{ $course->archived_at ? 'Restore course' : 'Archive course' }}">
                                        <i class="fas {{ $course->archived_at ? 'fa-undo' : 'fa-archive' }}" aria-hidden="true"></i>
                                    </button>
                                </form>
                                @endperm

                                {{-- Delete (only for courses with no academic history; otherwise the server explains and suggests archiving) --}}
                                @perm('courses.delete')
                                <form
                                    action="{{ route('courses.destroy', $course) }}"
                                    method="POST"
                                    class="d-inline"
                                    onsubmit="return confirm(@js(__("តើអ្នកពិតជាចង់លុបវគ្គសិក្សានេះមែនទេ?\nAre you sure you want to delete this course?")));"
                                >

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-outline-danger course-action-icon"
                                        title="{{ __('លុបវគ្គសិក្សា') }}"
                                        aria-label="Delete course"
                                    >
                                        <i
                                            class="fas fa-trash"
                                            aria-hidden="true"
                                        ></i>
                                    </button>

                                </form>
                                @endperm

                                </div>
                            </div>
                        @else
                            <div class="course-card-actions course-card-actions-browse">
                                @perm('chapters.view')
                                <a
                                    href="{{ route('courses.modules.index', $course) }}"
                                    class="btn course-action-browse"
                                    title="{{ __('មើលមាតិកាវគ្គសិក្សា') }}"
                                >
                                    {{ __('មើលមាតិកា') }}
                                    <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                </a>
                                @endperm
                            </div>
                        @endauth

                    </article>

                </div>

            @endforeach

        </div>


        {{-- =====================================================
             NO SEARCH RESULTS
             ===================================================== --}}
        <div
            class="course-no-results d-none"
            id="courseNoResults"
        >

            <span class="course-empty-icon">
                <i class="fas fa-search" aria-hidden="true"></i>
            </span>

            <h2 class="h6 font-weight-bold mb-2">
                {{ __('រកមិនឃើញវគ្គសិក្សា') }}
            </h2>

            <p class="mb-3">
                {{ __('សូមព្យាយាមផ្លាស់ប្តូរពាក្យស្វែងរក ឬតម្រងរបស់អ្នក។') }}
            </p>

            <button
                type="button"
                class="btn btn-outline-primary btn-sm"
                id="courseResetFilters"
            >
                <i
                    class="fas fa-undo mr-1"
                    aria-hidden="true"
                ></i>

                {{ __('កំណត់តម្រងឡើងវិញ') }}

            </button>

        </div>


        {{-- =====================================================
             PAGINATION
             ===================================================== --}}
        <nav
            class="course-pager d-none"
            id="coursePager"
            aria-label="Course pages"
        >

            <button
                type="button"
                class="course-page-btn"
                data-page="prev"
                aria-label="Previous page"
            >
                <i
                    class="fas fa-chevron-left"
                    aria-hidden="true"
                ></i>
            </button>

            <span
                class="course-page-numbers"
                id="coursePageNumbers"
            ></span>

            <button
                type="button"
                class="course-page-btn"
                data-page="next"
                aria-label="Next page"
            >
                <i
                    class="fas fa-chevron-right"
                    aria-hidden="true"
                ></i>
            </button>

        </nav>

    @endif

</div>


{{-- =============================================================
     ASSIGN TEACHER MODAL
     ============================================================= --}}
@auth

<div
    class="modal fade"
    id="assignTeacherModal"
    tabindex="-1"
    role="dialog"
    aria-labelledby="assignTeacherModalLabel"
    aria-hidden="true"
>

    <div
        class="modal-dialog modal-lg"
        role="document"
    >

        <form
            action="{{ route('courses.assign_teacher') }}"
            method="POST"
        >

            @csrf

            <input
                type="hidden"
                name="course_id"
                id="assign_teacher_course_id"
            >

            <div class="modal-content">

                <div class="modal-header">

                    <h5
                        class="modal-title"
                        id="assignTeacherModalLabel"
                    >
                        {{ __('ចាត់តាំងគ្រូបង្រៀន') }}
                    </h5>

                    <button
                        type="button"
                        class="close"
                        data-dismiss="modal"
                        aria-label="Close"
                    >
                        <span aria-hidden="true">&times;</span>
                    </button>

                </div>


                <div class="modal-body">

                    <div class="form-group mb-0">

                        <label for="assign_teacher_id">
                            {{ __('គ្រូបង្រៀន') }}
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            name="teacher_id"
                            id="assign_teacher_id"
                            class="form-control select2"
                            style="width: 100%;"
                            required
                        >

                            <option value="">
                                -- {{ __('ជ្រើសរើសគ្រូ') }} --
                            </option>

                            @foreach($teachers as $teacher)

                                <option value="{{ $teacher->teacher_id }}">
                                    {{ $teacher->full_name }}
                                </option>

                            @endforeach

                        </select>

                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-dismiss="modal"
                    >
                        {{ __('បោះបង់') }}
                    </button>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <i class="fas fa-save mr-1"></i>
                        {{ __('រក្សាទុក') }}
                    </button>

                </div>

            </div>

        </form>

    </div>

</div>


{{-- =============================================================
     ENROLL STUDENT MODAL
     ============================================================= --}}
<div
    class="modal fade"
    id="enrollStudentModal"
    tabindex="-1"
    role="dialog"
    aria-labelledby="enrollStudentModalLabel"
    aria-hidden="true"
>

    <div
        class="modal-dialog modal-lg"
        role="document"
    >

        <form
            action="{{ route('enrollments.store') }}"
            method="POST"
        >

            @csrf

            <input
                type="hidden"
                name="course_id"
                id="enroll_student_course_id"
            >

            <div class="modal-content">

                <div class="modal-header">

                    <h5
                        class="modal-title"
                        id="enrollStudentModalLabel"
                    >
                        {{ __('ចុះឈ្មោះសិស្ស') }}
                    </h5>

                    <button
                        type="button"
                        class="close"
                        data-dismiss="modal"
                        aria-label="Close"
                    >
                        <span aria-hidden="true">&times;</span>
                    </button>

                </div>


                <div class="modal-body">

                    <div class="form-group">

                        <label for="enroll_student_id">
                            {{ __('សិស្ស') }}
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            name="student_id"
                            id="enroll_student_id"
                            class="form-control select2"
                            style="width: 100%;"
                            required
                        >

                            <option value="">
                                -- {{ __('ជ្រើសរើសសិស្ស') }} --
                            </option>

                            @foreach($students as $student)

                                <option value="{{ $student->student_id }}">
                                    {{ $student->full_name }}
                                    ({{ $student->student_code }})
                                </option>

                            @endforeach

                        </select>

                    </div>


                    <div class="form-group">

                        <label for="enroll_date">
                            {{ __('កាលបរិច្ឆេទចុះឈ្មោះ') }}
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="date"
                            id="enroll_date" name="enrollment_date"
                            class="form-control"
                            value="{{ date('Y-m-d') }}"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="enroll_status">
                            {{ __('ស្ថានភាព') }}
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            id="enroll_status" name="status"
                            class="form-control"
                            required
                        >

                            <option value="studying">
                                {{ __('កំពុងសិក្សា (Studying)') }}
                            </option>

                            <option value="completed">
                                {{ __('បានបញ្ចប់ (Completed)') }}
                            </option>

                            <option value="dropped">
                                {{ __('បោះបង់ (Dropped)') }}
                            </option>

                        </select>

                    </div>


                    <div class="form-group mb-0">

                        <label for="enroll_note">
                            {{ __('កំណត់ចំណាំ') }}
                        </label>

                        <textarea
                            id="enroll_note" name="note" maxlength="1000"
                            class="form-control"
                            rows="3"
                        ></textarea>

                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-dismiss="modal"
                    >
                        {{ __('បោះបង់') }}
                    </button>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <i class="fas fa-save mr-1"></i>
                        {{ __('រក្សាទុក') }}
                    </button>

                </div>

            </div>

        </form>

    </div>

</div>


@push('scripts')

<script>
    $(document).ready(function() {

        const assignedTeachersMap = @json($assignedTeachersMap);
        const enrolledStudentsMap = @json($enrolledStudentsMap);

        // (Re)build the searchable list each time a dialog opens. Without removing the
        // previous one first, instances pile up and clicks on an option are lost.
        function initSelect2(selector, modalId) {
            const $el = $(selector);
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.select2('destroy');
            }
            $el.select2({
                theme: 'bootstrap4',
                width: '100%',
                dropdownParent: $(modalId)
            });
            $el.val(null).trigger('change');
        }

        $('.btn-assign-teacher').click(function() {

            const courseId = $(this).data('course-id');

            $('#assign_teacher_course_id').val(courseId);

            const assignedIds = assignedTeachersMap[courseId] || [];

            $('#assign_teacher_id option').each(function() {

                const teacherId = $(this).val();

                if (teacherId === "") {
                    return;
                }

                if (assignedIds.includes(parseInt(teacherId))) {
                    $(this).prop('disabled', true);
                } else {
                    $(this).prop('disabled', false);
                }

            });

            $('#assign_teacher_id').val(null);

            $('#assignTeacherModal').modal('show');

            initSelect2(
                '#assign_teacher_id',
                '#assignTeacherModal'
            );

        });


        $('.btn-enroll-student').click(function() {

            const courseId = $(this).data('course-id');

            $('#enroll_student_course_id').val(courseId);

            const enrolledIds = enrolledStudentsMap[courseId] || [];

            $('#enroll_student_id option').each(function() {

                const studentId = $(this).val();

                if (studentId === "") {
                    return;
                }

                if (enrolledIds.includes(parseInt(studentId))) {
                    $(this).prop('disabled', true);
                } else {
                    $(this).prop('disabled', false);
                }

            });

            $('#enroll_student_id').val(null);

            $('#enrollStudentModal').modal('show');

            initSelect2(
                '#enroll_student_id',
                '#enrollStudentModal'
            );

        });

    });
</script>

@endpush

@endauth


@push('scripts')

<script>

    (function () {

        var grid = document.getElementById('courseCardGrid');

        if (!grid) {
            return;
        }

        grid.querySelectorAll('.course-more').forEach(function (trigger) {
            const menu = trigger.nextElementSibling;
            function positionMenu() {
                const rect = trigger.getBoundingClientRect();
                const below = window.innerHeight - rect.bottom - 14;
                const above = rect.top - 14;
                const upwards = below < menu.scrollHeight && above > below;
                menu.style.maxHeight = Math.max(0, upwards ? above : below) + 'px';
                menu.style.top = (upwards ? rect.top - menu.offsetHeight - 6 : rect.bottom + 6) + 'px';
                menu.style.left = Math.max(8, Math.min(rect.right - menu.offsetWidth, window.innerWidth - menu.offsetWidth - 8)) + 'px';
            }
            menu.addEventListener('toggle', function (event) {
                if (event.newState === 'open') {
                    positionMenu();
                    window.addEventListener('resize', positionMenu);
                    window.addEventListener('scroll', positionMenu, true);
                } else {
                    window.removeEventListener('resize', positionMenu);
                    window.removeEventListener('scroll', positionMenu, true);
                }
            });
            menu.addEventListener('click', function (event) {
                if (event.target.closest('.course-action-icon') && menu.hidePopover) menu.hidePopover();
            });
        });

        var viewButtons = document.querySelectorAll('[data-course-view]');
        function setCourseView(view) {
            grid.classList.toggle('is-list', view === 'list');
            viewButtons.forEach(function (button) {
                button.setAttribute('aria-pressed', String(button.dataset.courseView === view));
            });
        }
        viewButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                setCourseView(button.dataset.courseView);
                try { localStorage.setItem('courses.view', button.dataset.courseView); } catch {}
            });
        });
        try {
            const saved = localStorage.getItem('courses.view');
            if (saved === 'list' || (!saved && window.matchMedia('(min-width: 1280px)').matches)) {
                setCourseView('list');
            }
        } catch {}

        var cards = Array.prototype.slice.call(
            grid.querySelectorAll('[data-course-card]')
        );

        var filterButton = document.getElementById('courseFiltersButton');
        var filterOptions = document.getElementById('courseFilterOptions');
        filterOptions.querySelectorAll('select').forEach(function (select) {
            select.dataset.initialValue = (select.querySelector('option[selected]') || select.options[0]).value;
        });
        filterButton.addEventListener('click', function () {
            filterOptions.hidden = !filterOptions.hidden;
            filterButton.setAttribute('aria-expanded', String(!filterOptions.hidden));
        });

        var searchInput =
            document.getElementById('courseSearchInput');

        var categoryFilter =
            document.getElementById('courseCategoryFilter');

        var statusFilter =
            document.getElementById('courseStatusFilter');

        var sortSelect =
            document.getElementById('courseSort');

        var pageSizeSelect =
            document.getElementById('coursePageSize');

        var counter =
            document.getElementById('courseResultCount');

        var noResults =
            document.getElementById('courseNoResults');

        var resetButton =
            document.getElementById('courseResetFilters');

        var pager =
            document.getElementById('coursePager');

        var pageNumbers =
            document.getElementById('coursePageNumbers');

        var debounceTimer = null;

        var currentPage = 1;

        var totalCourses = cards.length;


        if (totalCourses === 0) {
            return;
        }


        function fieldValue(element) {

            return element
                ? String(element.value || '')
                : '';

        }


        function perPageCount(listLength) {

            var size =
                fieldValue(pageSizeSelect) || '9';

            if (size === 'all') {

                return listLength > 0
                    ? listLength
                    : 1;

            }

            return parseInt(size, 10) || 9;

        }


        function sortCards() {

            var mode =
                fieldValue(sortSelect) || 'newest';

            var sorted =
                cards.sort(function(first, second) {

                    var firstNumber;
                    var secondNumber;

                    switch (mode) {

                        case 'name':

                            return (
                                first.dataset.name || ''
                            ).localeCompare(
                                second.dataset.name || ''
                            );

                        case 'code':

                            return (
                                first.dataset.code || ''
                            ).localeCompare(
                                second.dataset.code || ''
                            );

                        case 'enrollments':

                            firstNumber =
                                parseInt(
                                    first.dataset.enrollments || '0',
                                    10
                                ) || 0;

                            secondNumber =
                                parseInt(
                                    second.dataset.enrollments || '0',
                                    10
                                ) || 0;

                            return secondNumber - firstNumber;

                        case 'lessons':

                            firstNumber =
                                parseInt(
                                    first.dataset.lessons || '0',
                                    10
                                ) || 0;

                            secondNumber =
                                parseInt(
                                    second.dataset.lessons || '0',
                                    10
                                ) || 0;

                            return secondNumber - firstNumber;

                        default:

                            firstNumber =
                                parseInt(
                                    first.dataset.order || '0',
                                    10
                                ) || 0;

                            secondNumber =
                                parseInt(
                                    second.dataset.order || '0',
                                    10
                                ) || 0;

                            return secondNumber - firstNumber;
                    }

                });


            sorted.forEach(function(card) {

                grid.appendChild(card);

            });

        }


        function matchingCards() {

            var term =
                fieldValue(searchInput)
                    .trim()
                    .toLowerCase();

            var category =
                fieldValue(categoryFilter);

            var status =
                fieldValue(statusFilter);


            return cards.filter(function(card) {

                if (
                    term !== '' &&
                    (card.dataset.search || '')
                        .indexOf(term) === -1
                ) {
                    return false;
                }


                if (
                    category !== '' &&
                    card.dataset.category !== category
                ) {
                    return false;
                }


                if (
                    status !== '' &&
                    card.dataset.status !== status
                ) {
                    return false;
                }


                return true;

            });

        }


        function buildPager(totalPages) {

            if (!pager || !pageNumbers) {
                return;
            }

            pageNumbers.innerHTML = '';


            if (totalPages <= 1) {

                pager.classList.add('d-none');

                return;
            }


            pager.classList.remove('d-none');


            for (
                var page = 1;
                page <= totalPages;
                page++
            ) {

                var button =
                    document.createElement('button');

                button.type = 'button';

                button.className =
                    'course-page-btn' +
                    (
                        page === currentPage
                            ? ' is-active'
                            : ''
                    );

                button.setAttribute(
                    'data-page',
                    String(page)
                );

                button.textContent =
                    String(page);


                if (page === currentPage) {

                    button.setAttribute(
                        'aria-current',
                        'page'
                    );

                }


                pageNumbers.appendChild(button);

            }


            var previous =
                pager.querySelector(
                    '[data-page="prev"]'
                );

            var next =
                pager.querySelector(
                    '[data-page="next"]'
                );


            if (previous) {

                previous.disabled =
                    currentPage === 1;

            }


            if (next) {

                next.disabled =
                    currentPage >= totalPages;

            }

        }


        function render() {
            const changed = Array.from(filterOptions.querySelectorAll('select')).filter(select => select.value !== select.dataset.initialValue);
            document.getElementById('courseFilterCount').textContent = changed.length || '';
            document.getElementById('clearCourseFilters').hidden = !changed.length && !searchInput.value;

            var list =
                matchingCards();

            var perPage =
                perPageCount(list.length);

            var totalPages =
                Math.max(
                    1,
                    Math.ceil(
                        list.length / perPage
                    )
                );

            var from;
            var to;


            if (currentPage > totalPages) {

                currentPage =
                    totalPages;

            }


            cards.forEach(function(card) {

                card.classList.add('d-none');

            });


            var visible =
                list.slice(
                    (currentPage - 1) * perPage,
                    currentPage * perPage
                );


            visible.forEach(function(card) {

                card.classList.remove('d-none');

            });


            grid.hidden = list.length === 0;
            if (noResults) {

                noResults.classList.toggle(
                    'd-none',
                    list.length !== 0
                );

            }


            if (counter) {

                if (list.length === 0) {

                    counter.textContent =
                        @js(__('មិនមានលទ្ធផល'));

                } else {

                    from =
                        (currentPage - 1) *
                        perPage + 1;

                    to =
                        from +
                        visible.length - 1;


                    counter.textContent =
                        @js(__('បង្ហាញ ')) +
                        from +
                        '–' +
                        to +
                        @js(__(' នៃ ')) +
                        list.length +
                        @js(__(' វគ្គសិក្សា')) +
                        (
                            list.length === totalCourses
                                ? ''
                                : @js(__(' (ចម្រាញ់ពី ')) +
                                  totalCourses +
                                  ')'
                        );

                }

            }


            buildPager(totalPages);

        }


        function refresh() {

            currentPage = 1;

            render();

        }


        if (searchInput) {

            searchInput.addEventListener(
                'input',
                function() {

                    window.clearTimeout(
                        debounceTimer
                    );

                    debounceTimer =
                        window.setTimeout(
                            refresh,
                            150
                        );

                }
            );

        }


        [
            categoryFilter,
            statusFilter,
            pageSizeSelect
        ].forEach(function(element) {

            if (element) {

                element.addEventListener(
                    'change',
                    refresh
                );

            }

        });


        if (sortSelect) {

            sortSelect.addEventListener(
                'change',
                function() {

                    sortCards();

                    refresh();

                }
            );

        }


        if (pager) {

            pager.addEventListener(
                'click',
                function(event) {

                    var button =
                        event.target.closest(
                            '[data-page]'
                        );


                    if (!button || button.disabled) {
                        return;
                    }


                    var target =
                        button.getAttribute(
                            'data-page'
                        );

                    var list =
                        matchingCards();

                    var totalPages =
                        Math.max(
                            1,
                            Math.ceil(
                                list.length /
                                perPageCount(list.length)
                            )
                        );


                    if (target === 'prev') {

                        currentPage =
                            Math.max(
                                1,
                                currentPage - 1
                            );

                    } else if (target === 'next') {

                        currentPage =
                            Math.min(
                                totalPages,
                                currentPage + 1
                            );

                    } else {

                        currentPage =
                            parseInt(
                                target,
                                10
                            ) || 1;

                    }


                    render();


                    window.scrollTo(
                        0,
                        Math.max(
                            0,
                            grid.getBoundingClientRect().top +
                            window.pageYOffset -
                            90
                        )
                    );

                }
            );

        }


        document.getElementById('clearCourseFilters').addEventListener('click', function () {
            resetButton.click();
            searchInput.focus();
        });
        if (resetButton) {

            resetButton.addEventListener(
                'click',
                function() {

                    if (searchInput) {
                        searchInput.value = '';
                    }

                    if (categoryFilter) {
                        categoryFilter.value = '';
                    }

                    if (statusFilter) {
                        statusFilter.value = '';
                    }

                    if (sortSelect) {
                        sortSelect.value = 'newest';
                    }

                    if (pageSizeSelect) {
                        pageSizeSelect.value = '9';
                    }


                    sortCards();

                    refresh();

                }
            );

        }


        sortCards();

        render();

    })();

</script>

@endpush

@perm('courses.publish')
<div class="modal fade" id="courseReviewModal" tabindex="-1" role="dialog" aria-labelledby="courseReviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form method="POST" class="modal-content" id="courseReviewForm">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="courseReviewTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-3"><b id="courseReviewName"></b></p>
                <div class="form-group" id="courseReviewVisibility">
                    <label for="crv">{{ __('អ្នកណាអាចមើលឃើញ (Who can see it)') }}</label>
                    <select name="visibility" id="crv" class="form-control">
                        <option value="public">{{ __('សាធារណៈ — គ្រប់គ្នា (Public)') }}</option>
                        <option value="university_students">{{ __('តែនិស្សិតសាកលវិទ្យាល័យ (University students)') }}</option>
                        <option value="private">{{ __('ឯកជន — តែនិស្សិតដែលបានចុះឈ្មោះ (Private, enrolled only)') }}</option>
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label for="crn" id="courseReviewNoteLabel"></label>
                    <textarea name="review_note" id="crn" rows="3" class="form-control" maxlength="1000"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('បោះបង់') }}</button>
                <button type="submit" class="btn" id="courseReviewSubmit"></button>
            </div>
        </form>
    </div>
</div>
@endperm

@push('styles')
<style>
    .course-approval-tabs { display: flex; gap: 16px; margin: 0 0 14px; border-bottom: 1px solid #dbe3ed; overflow-x: auto; }
    .course-approval-tabs a { display: inline-flex; flex-shrink: 0; align-items: center; gap: 6px; padding: 10px 4px; border-bottom: 3px solid transparent; color: #52637a; font-size: 13.5px; font-weight: 600; }
    .course-approval-tabs a:hover { color: #0568a0; text-decoration: none; }
    .course-approval-tabs a.active { color: #0568a0; border-color: currentColor; }

    .course-approval-tabs a .count { background: #e2e8f0; color: #334155; border-radius: 99px; padding: 0 7px; font-size: 11.5px; }
    .course-approval-tabs a.attention .count { background: #f59e0b; color: #fff; }
    .course-approval-tabs a.active .count { background: #dceffc; color: #045280; }
    .course-review-note { margin-top: 6px; font-size: 12px; color: #b91c1c; background: #fef2f2; border-radius: 8px; padding: 6px 8px; }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    $('#courseReviewModal').on('show.bs.modal', function (e) {
        const b = $(e.relatedTarget), approve = b.data('mode') === 'approve';
        $('#courseReviewForm').attr('action', b.data('action'));
        $('#courseReviewName').text(b.data('course'));
        $('#courseReviewTitle').text(approve ? @js(__('អនុម័តវគ្គសិក្សា (Approve course)')) : @js(__('ស្នើឱ្យកែប្រែ (Request changes)')));
        $('#courseReviewVisibility').toggle(approve);
        $('#crv').prop('disabled', !approve).val(b.data('visibility') || 'public');
        $('#courseReviewNoteLabel').text(approve ? @js(__('មតិយោបល់ (ស្រេចចិត្ត)')) : @js(__('មូលហេតុ — គ្រូនឹងឃើញសារនេះ *')));
        $('#crn').val('').prop('required', !approve).attr('minlength', approve ? null : 5);
        $('#courseReviewSubmit').attr('class', 'btn ' + (approve ? 'btn-success' : 'btn-danger'))
            .text(approve ? @js(__('អនុម័ត (Approve)')) : @js(__('ផ្ញើត្រឡប់ទៅគ្រូ (Send back)')));
    });
});
</script>
@endpush

@endsection
