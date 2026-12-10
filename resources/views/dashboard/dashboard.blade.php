@extends('layouts.master')

@section('title', 'ផ្ទាំងគ្រប់គ្រង | LMS')

@php
    /*
     | Presentation-only helpers and defaults.
     | Every number below comes from the data DashboardController already
     | provides - no backend, model, route or database change is made here.
     */
    $totalCourses      = $totalCourses ?? 0;
    $activeCourses     = $activeCourses ?? 0;
    $totalStudents     = $totalStudents ?? 0;
    $totalTeachers     = $totalTeachers ?? 0;
    $totalEnrollments  = $totalEnrollments ?? 0;
    $totalLessons      = $totalLessons ?? 0;
    $totalModules      = $totalModules ?? 0;
    $totalCategories   = $totalCategories ?? 0;
    $totalDepartments  = $totalDepartments ?? 0;
    $totalFaculties    = $totalFaculties ?? 0;
    $completionRate    = (int) ($completionRate ?? 0);
    $recentEnrollments = $recentEnrollments ?? collect();
    $popularCourses    = $popularCourses ?? collect();
    $maxEnrollments    = $maxEnrollments ?? 1;
    $recentCourses     = $recentCourses ?? collect();
    $recentStudents    = $recentStudents ?? collect();
    $dashRole          = $dashRole ?? 'admin';
    $isTeacherView     = $dashRole === 'teacher';
    $totalHomework     = $totalHomework ?? 0;
    $totalQuizzes      = $totalQuizzes ?? 0;
    $toGrade           = $toGrade ?? 0;

    /* Show a link only when the signed-in user may open it (no 403 pages). */
    $permSet = auth()->user()?->permissions() ?? [];
    $permSet = $permSet instanceof \Illuminate\Support\Collection ? $permSet->all() : (array) $permSet;
    $can = fn (string ...$perms) => (bool) array_intersect($perms, $permSet);

    /* Initials for avatar bubbles - multi-byte safe for Khmer names. */
    $initialsOf = function ($name) {
        $name = trim((string) $name);

        if ($name === '') {
            return '?';
        }

        return \Illuminate\Support\Str::upper(
            collect(preg_split('/[\s._-]+/u', $name))
                ->filter()
                ->map(fn ($part) => mb_substr($part, 0, 1))
                ->take(2)
                ->implode('')
        );
    };

    /* Friendly date label used by the activity feed. */
    $activityDate = function ($date) {
        if (empty($date)) {
            return '';
        }

        $moment = $date instanceof \Carbon\CarbonInterface ? $date : \Carbon\Carbon::parse($date);

        if ($moment->isToday()) {
            return 'ថ្ងៃនេះ ' . $moment->format('H:i');
        }

        if ($moment->isYesterday()) {
            return 'ម្សិលមិញ ' . $moment->format('H:i');
        }

        return $moment->format('d/m/Y');
    };

    $studentName = function ($student) {
        if (! $student) {
            return 'N/A';
        }

        return trim((string) $student->full_name) !== ''
            ? $student->full_name
            : (string) ($student->student_code ?? 'N/A');
    };
@endphp
@php
    /* "Recent activities": merged from the newest records the controller loaded. */
    $activities = collect();

    foreach ($recentEnrollments->take(3) as $enrollment) {
        $activities->push([
            'icon'    => 'fas fa-user-check',
            'tone'    => 'primary',
            'title'   => $studentName($enrollment->student),
            'message' => 'បានចុះឈ្មោះចូលវគ្គសិក្សា',
            'subject' => $enrollment->course->course_name ?? 'N/A',
            'at'      => $enrollment->enrollment_date
                ? \Carbon\Carbon::parse($enrollment->enrollment_date)
                : $enrollment->created_at,
            'url'     => $can('enrollments.view') ? route('enrollments.index') : null,
        ]);
    }

    foreach ($recentStudents->take(3) as $student) {
        $activities->push([
            'icon'    => 'fas fa-user-graduate',
            'tone'    => 'success',
            'title'   => $studentName($student),
            'message' => 'សិស្សថ្មីត្រូវបានចុះឈ្មោះក្នុងប្រព័ន្ធ',
            'subject' => $student->student_code ?? '',
            'at'      => $student->created_at,
            'url'     => $can('students.view') ? route('students.index') : null,
        ]);
    }

    foreach ($recentCourses->take(3) as $course) {
        $activities->push([
            'icon'    => 'fas fa-book-open',
            'tone'    => 'info',
            'title'   => $course->course_name,
            'message' => 'វគ្គសិក្សាថ្មីត្រូវបានបង្កើត',
            'subject' => $course->course_code ?? '',
            'at'      => $course->created_at,
            'url'     => $can('courses.view') ? route('courses.modules.index', $course->course_id) : null,
        ]);
    }

    $activities = $activities
        ->filter(fn ($activity) => ! empty($activity['at']))
        ->sortByDesc(fn ($activity) => $activity['at'])
        ->take(6)
        ->values();

    /* Completion figures - real counts, not only a percentage. */
    $completedRate        = min(100, max(0, $completionRate));
    $remainingRate        = max(0, 100 - $completedRate);
    $completedEnrollments = (int) ($completedEnrollments ?? round($totalEnrollments * $completedRate / 100));
    $openEnrollments      = max(0, $totalEnrollments - $completedEnrollments);
@endphp

@section('content')
<section class="content-header px-0">
    <div class="container-fluid px-0">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-7">
                @if($isTeacherView)
                    <h1 class="mb-1 font-weight-bold">សួស្តី {{ auth()->user()->name }}</h1>
                    <p class="text-muted mb-0">ទិដ្ឋភាពទូទៅនៃវគ្គសិក្សាដែលអ្នកបង្រៀន (Your teaching overview)</p>
                @else
                    <h1 class="mb-1 font-weight-bold">ផ្ទាំងគ្រប់គ្រងព័ត៌មានទូទៅ</h1>
                    <p class="text-muted mb-0">ទិដ្ឋភាពទូទៅជាក់ស្តែងនៃប្រព័ន្ធគ្រប់គ្រងការសិក្សា (Real-time system overview)</p>
                @endif
            </div>
            <div class="col-sm-5">
                <span class="role-chip role-chip-{{ $dashRole }}">
                    <i class="fas {{ $isTeacherView ? 'fa-chalkboard-teacher' : 'fa-user-shield' }}" aria-hidden="true"></i>
                    {{ $isTeacherView ? 'គ្រូបង្រៀន · Teacher' : 'អ្នកគ្រប់គ្រង · Administrator' }}
                </span>
                <ol class="breadcrumb float-sm-right mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active">Dashboard</li>
                </ol>
            </div>
        </div>
    </div>
</section>
{{-- ======================= KEY STATISTICS ======================= --}}
@php
    $kpis = $isTeacherView
        ? [
            ['icon' => 'fa-book-open', 'tone' => 'info', 'kh' => 'វគ្គសិក្សារបស់ខ្ញុំ', 'en' => 'My Courses', 'value' => $totalCourses,
             'perm' => 'courses.view', 'route' => 'courses.index', 'more' => 'មើលវគ្គសិក្សា'],
            ['icon' => 'fa-user-graduate', 'tone' => 'warning', 'kh' => 'សិស្សរបស់ខ្ញុំ', 'en' => 'My Students', 'value' => $totalStudents,
             'perm' => 'students.view', 'route' => 'students.index', 'more' => 'មើលបញ្ជីសិស្ស'],
            ['icon' => 'fa-user-check', 'tone' => 'primary', 'kh' => 'ការចុះឈ្មោះ', 'en' => 'Enrollments', 'value' => $totalEnrollments,
             'perm' => 'attendance.view', 'route' => 'attendances.index', 'more' => 'កត់វត្តមាន'],
            ['icon' => 'fa-clipboard-check', 'tone' => 'danger', 'kh' => 'កិច្ចការរង់ចាំដាក់ពិន្ទុ', 'en' => 'Homework to Grade', 'value' => $toGrade,
             'perm' => 'grades.view', 'route' => 'scores.index', 'more' => 'ដាក់ពិន្ទុ'],
        ]
        : [
            ['icon' => 'fa-user-graduate', 'tone' => 'warning', 'kh' => 'សិស្សសរុប', 'en' => 'Total Students', 'value' => $totalStudents,
             'perm' => 'students.view', 'route' => 'students.index', 'more' => 'មើលបញ្ជីសិស្ស'],
            ['icon' => 'fa-chalkboard-teacher', 'tone' => 'danger', 'kh' => 'គ្រូបង្រៀនសរុប', 'en' => 'Total Teachers', 'value' => $totalTeachers,
             'perm' => 'instructors.view', 'route' => 'teachers.index', 'more' => 'មើលបញ្ជីគ្រូ'],
            ['icon' => 'fa-book-open', 'tone' => 'info', 'kh' => 'វគ្គសិក្សាសរុប', 'en' => 'Total Courses', 'value' => $totalCourses,
             'perm' => 'courses.view', 'route' => 'courses.index', 'more' => 'មើលវគ្គសិក្សា'],
            ['icon' => 'fa-user-check', 'tone' => 'primary', 'kh' => 'ការចុះឈ្មោះរៀន', 'en' => 'Enrollments', 'value' => $totalEnrollments,
             'perm' => 'enrollments.view', 'route' => 'enrollments.index', 'more' => 'គ្រប់គ្រងការចុះឈ្មោះ'],
        ];

    $miniStats = $isTeacherView
        ? [
            ['icon' => 'fa-check-circle', 'tone' => 'success', 'kh' => 'វគ្គសកម្ម', 'en' => 'Active Courses', 'value' => $activeCourses, 'perm' => 'courses.view', 'route' => 'courses.index'],
            ['icon' => 'fa-layer-group', 'tone' => 'info', 'kh' => 'ម៉ូឌុល', 'en' => 'Modules', 'value' => $totalModules, 'perm' => 'courses.view', 'route' => 'courses.index'],
            ['icon' => 'fa-play-circle', 'tone' => 'primary', 'kh' => 'មេរៀន', 'en' => 'Lessons', 'value' => $totalLessons, 'perm' => 'courses.view', 'route' => 'courses.index'],
            ['icon' => 'fa-tasks', 'tone' => 'warning', 'kh' => 'កិច្ចការផ្ទះ', 'en' => 'Homework', 'value' => $totalHomework, 'perm' => null, 'route' => null],
            ['icon' => 'fa-question-circle', 'tone' => 'secondary', 'kh' => 'កម្រងសំណួរ', 'en' => 'Quizzes', 'value' => $totalQuizzes, 'perm' => null, 'route' => null],
            ['icon' => 'fa-graduation-cap', 'tone' => 'danger', 'kh' => 'អត្រាបញ្ចប់', 'en' => 'Completion', 'value' => $completionRate . '%', 'perm' => 'progress.view', 'route' => 'scores.index'],
        ]
        : [
            ['icon' => 'fa-check-circle', 'tone' => 'success', 'kh' => 'វគ្គសកម្ម', 'en' => 'Active Courses', 'value' => $activeCourses, 'perm' => 'courses.view', 'route' => 'courses.index'],
            ['icon' => 'fa-play-circle', 'tone' => 'primary', 'kh' => 'មេរៀន', 'en' => 'Lessons', 'value' => $totalLessons, 'perm' => 'courses.view', 'route' => 'courses.index'],
            ['icon' => 'fa-layer-group', 'tone' => 'info', 'kh' => 'ម៉ូឌុល', 'en' => 'Modules', 'value' => $totalModules, 'perm' => 'courses.view', 'route' => 'courses.index'],
            ['icon' => 'fa-tags', 'tone' => 'warning', 'kh' => 'ប្រភេទវគ្គ', 'en' => 'Categories', 'value' => $totalCategories, 'perm' => 'categories.view', 'route' => 'course-categories.index'],
            ['icon' => 'fa-university', 'tone' => 'secondary', 'kh' => 'មហាវិទ្យាល័យ', 'en' => 'Faculties', 'value' => $totalFaculties, 'perm' => 'academics.view', 'route' => 'faculties.index'],
            ['icon' => 'fa-sitemap', 'tone' => 'danger', 'kh' => 'ដេប៉ាតឺម៉ង់', 'en' => 'Departments', 'value' => $totalDepartments, 'perm' => 'academics.view', 'route' => 'departments.index'],
        ];
@endphp
<div class="row">
    @foreach($kpis as $kpi)
        <div class="col-xl-3 col-md-6">
            <div class="card dash-card kpi-card h-100">
                <div class="card-body kpi-body">
                    <span class="kpi-titles">
                        <span class="kpi-label">{{ $kpi['kh'] }}</span>
                        <span class="kpi-label-en">{{ $kpi['en'] }}</span>
                        <span class="kpi-value">{{ number_format($kpi['value']) }}</span>
                    </span>
                    <span class="kpi-icon kpi-icon-{{ $kpi['tone'] }}"><i class="fas {{ $kpi['icon'] }}" aria-hidden="true"></i></span>
                </div>
                @if($can($kpi['perm']))
                    <a href="{{ route($kpi['route']) }}" class="kpi-footer">
                        {{ $kpi['more'] }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </div>
    @endforeach
</div>
{{-- ======================= TEACHER WORKSPACE ======================= --}}
@if($isTeacherView && ! empty($workspace))
    <div class="mt-2">@include('dashboard._teacher-workspace', ['workspace' => $workspace])</div>
@endif
{{-- ======================= SECONDARY METRICS ======================= --}}
<div class="row">
    @foreach($miniStats as $stat)
        @php $statLink = $stat['route'] && $can($stat['perm']) ? route($stat['route']) : null; @endphp
        <div class="col-xl-2 col-md-4 col-6">
            <{{ $statLink ? 'a' : 'div' }} @if($statLink) href="{{ $statLink }}" @endif class="mini-stat h-100">
                <span class="mini-stat-icon text-{{ $stat['tone'] }} bg-{{ $stat['tone'] }}-soft"><i class="fas {{ $stat['icon'] }}" aria-hidden="true"></i></span>
                <span class="mini-stat-body">
                    <span class="mini-stat-value">{{ is_numeric($stat['value']) ? number_format($stat['value']) : $stat['value'] }}</span>
                    <span class="mini-stat-label">{{ $stat['kh'] }} <em>{{ $stat['en'] }}</em></span>
                </span>
            </{{ $statLink ? 'a' : 'div' }}>
        </div>
    @endforeach
</div>
{{-- ======================= CHARTS ======================= --}}
<div class="row">
    <div class="col-xl-8">
        <div class="card dash-card h-100">
            <div class="dash-card-header">
                <h3 class="dash-card-title">
                    <i class="fas fa-chart-bar text-primary" aria-hidden="true"></i>
                    {{ $isTeacherView ? 'សិស្សក្នុងវគ្គរបស់ខ្ញុំ (Students per Course)' : 'វគ្គសិក្សាពេញនិយម (Top Courses by Enrollments)' }}
                </h3>
                @if($can('courses.view'))
                <a href="{{ route('courses.index') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-list mr-1" aria-hidden="true"></i>ទាំងអស់ (All)
                </a>
                @endif
            </div>
            <div class="card-body">
                @if(count($popularCourses) > 0)
                    @php $popularTotal = max(1, (int) $popularCourses->sum('enrollments_count')); @endphp
                    <ol class="rank-list">
                        @foreach($popularCourses as $i => $course)
                            @php
                                $count = (int) $course->enrollments_count;
                                $width = $maxEnrollments > 0 ? round($count / $maxEnrollments * 100) : 0;
                            @endphp
                            <li class="rank-item">
                                <span class="rank-no {{ $i === 0 ? 'rank-no-top' : '' }}">{{ $i + 1 }}</span>
                                <div class="rank-main">
                                    <div class="rank-row">
                                        @if($can('courses.view'))
                                            <a href="{{ route('courses.modules.index', $course->course_id) }}" class="rank-name" title="{{ $course->course_name }}">{{ $course->course_name }}</a>
                                        @else
                                            <span class="rank-name" title="{{ $course->course_name }}">{{ $course->course_name }}</span>
                                        @endif
                                        <span class="rank-count">
                                            <strong>{{ number_format($count) }}</strong>
                                            <small>នាក់ · {{ round($count / $popularTotal * 100) }}%</small>
                                        </span>
                                    </div>
                                    <div class="rank-track" role="presentation">
                                        <span class="rank-bar" style="width: {{ max($width, $count > 0 ? 2 : 0) }}%"></span>
                                    </div>
                                    @if(! empty($course->course_code))
                                        <small class="rank-code">{{ $course->course_code }}</small>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <div class="empty-state">
                        <i class="fas fa-chart-bar d-block mb-2"></i>
                        មិនទាន់មានទិន្នន័យវគ្គសិក្សាសម្រាប់បង្ហាញក្រាបទេ (No course data yet)
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card dash-card h-100">
            <div class="dash-card-header">
                <h3 class="dash-card-title">
                    <i class="fas fa-chart-pie text-success" aria-hidden="true"></i>
                    អត្រាបញ្ចប់ការសិក្សា (Completion Rate)
                </h3>
            </div>
            <div class="card-body d-flex flex-column">
                @if($totalEnrollments > 0)
                    <div class="chart-box chart-box-doughnut">
                        <canvas id="completionChart" role="img" aria-label="អត្រាបញ្ចប់ការសិក្សា"></canvas>
                        <div class="chart-center">
                            <span class="chart-center-value">{{ $completedRate }}%</span>
                            <span class="chart-center-label">បានបញ្ចប់</span>
                        </div>
                    </div>
                    <div class="split-stats mt-3">
                        <div class="split-stat">
                            <span class="split-dot split-dot-done"></span>
                            <span class="split-label">បានបញ្ចប់ <em>Completed</em></span>
                            <span class="split-value">{{ number_format($completedEnrollments) }} <small>({{ $completedRate }}%)</small></span>
                        </div>
                        <div class="split-stat">
                            <span class="split-dot split-dot-open"></span>
                            <span class="split-label">មិនទាន់បញ្ចប់ <em>Not completed</em></span>
                            <span class="split-value">{{ number_format($openEnrollments) }} <small>({{ $remainingRate }}%)</small></span>
                        </div>
                    </div>
                    <p class="dash-note mb-0 mt-auto pt-3">
                        <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>
                        គិតលើការចុះឈ្មោះសរុប {{ number_format($totalEnrollments) }} {{ $isTeacherView ? 'ក្នុងវគ្គរបស់អ្នក' : 'ក្នុងប្រព័ន្ធ' }}។
                    </p>
                @else
                    <div class="empty-state">
                        <i class="fas fa-chart-pie d-block mb-2"></i>
                        មិនទាន់មានការចុះឈ្មោះសម្រាប់គណនាអត្រាបញ្ចប់ទេ (No enrollment data yet)
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
{{-- ======================= RECENT ENROLLMENTS + ACTIVITIES ======================= --}}
<div class="row">
    <div class="col-xl-7">
        <div class="card dash-card h-100">
            <div class="dash-card-header">
                <h3 class="dash-card-title">
                    <i class="fas fa-user-clock text-primary" aria-hidden="true"></i>
                    ការចុះឈ្មោះថ្មីៗ (Recent Enrollments)
                </h3>
                @if($can('enrollments.view'))
                <a href="{{ route('enrollments.index') }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-list mr-1" aria-hidden="true"></i>មើលទាំងអស់
                </a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-hover dash-table mb-0">
                    <thead>
                        <tr>
                            <th>សិស្ស (Student)</th>
                            <th>វគ្គសិក្សា (Course)</th>
                            <th class="d-none d-lg-table-cell">កាលបរិច្ឆេទ (Date)</th>
                            <th class="text-center">ស្ថានភាព (Status)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentEnrollments as $enrollment)
                            @php
                                $status = strtolower($enrollment->status ?? 'studying');
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="avatar-circle bg-primary-soft text-primary font-weight-bold">
                                            {{ $initialsOf($studentName($enrollment->student)) }}
                                        </span>
                                        <span class="ml-2">
                                            <span class="d-block font-weight-bold text-dark">
                                                {{ $studentName($enrollment->student) }}
                                            </span>
                                            <small class="text-muted">{{ $enrollment->student->student_code ?? '' }}</small>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <span class="font-weight-600 text-dark">{{ $enrollment->course->course_name ?? 'N/A' }}</span>
                                    <br>
                                    <small class="badge badge-light border">{{ $enrollment->course->course_code ?? '' }}</small>
                                </td>
                                <td class="d-none d-lg-table-cell text-muted">
                                    <i class="far fa-calendar-alt mr-1" aria-hidden="true"></i>
                                    {{ $enrollment->enrollment_date
                                        ? \Carbon\Carbon::parse($enrollment->enrollment_date)->format('d/m/Y')
                                        : ($enrollment->created_at ? $enrollment->created_at->format('d/m/Y') : '—') }}
                                </td>
                                <td class="text-center">
                                    @if($status === 'completed')
                                        <span class="badge badge-success px-2 py-1"><i class="fas fa-check mr-1" aria-hidden="true"></i> Completed</span>
                                    @elseif($status === 'studying' || $status === 'active')
                                        <span class="badge badge-info px-2 py-1"><i class="fas fa-book-reader mr-1" aria-hidden="true"></i> Studying</span>
                                    @elseif($status === 'dropped' || $status === 'cancelled')
                                        <span class="badge badge-danger px-2 py-1"><i class="fas fa-times mr-1" aria-hidden="true"></i> Dropped</span>
                                    @else
                                        <span class="badge badge-warning px-2 py-1">{{ ucfirst($status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block text-gray-300" aria-hidden="true"></i>
                                    មិនទាន់មានការចុះឈ្មោះនៅឡើយទេ (No enrollments recorded yet)
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(count($recentEnrollments) > 0 && $can('enrollments.view'))
                <div class="dash-card-footer">
                    <a href="{{ route('enrollments.index') }}" class="dash-link">
                        គ្រប់គ្រងការចុះឈ្មោះទាំងអស់ <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i>
                    </a>
                </div>
            @endif
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card dash-card h-100">
            <div class="dash-card-header">
                <h3 class="dash-card-title">
                    <i class="fas fa-stream text-info" aria-hidden="true"></i>
                    សកម្មភាពថ្មីៗ (Recent Activities)
                </h3>
                <span class="badge badge-light border">{{ $activities->count() }}</span>
            </div>
            <div class="card-body">
                @if($activities->count() > 0)
                    <div class="activity-list">
                        @foreach($activities as $activity)
                            <{{ $activity['url'] ? 'a' : 'div' }} @if($activity['url']) href="{{ $activity['url'] }}" @endif class="activity-item">
                                <span class="activity-dot activity-dot-{{ $activity['tone'] }}">
                                    <i class="{{ $activity['icon'] }}" aria-hidden="true"></i>
                                </span>
                                <span class="activity-body">
                                    <span class="activity-title">{{ $activity['title'] }}</span>
                                    <span class="activity-text">
                                        {{ $activity['message'] }}
                                        @if(! empty($activity['subject']))
                                            <strong>{{ $activity['subject'] }}</strong>
                                        @endif
                                    </span>
                                    <span class="activity-time">
                                        <i class="far fa-clock" aria-hidden="true"></i> {{ $activityDate($activity['at']) }}
                                    </span>
                                </span>
                            </{{ $activity['url'] ? 'a' : 'div' }}>
                        @endforeach
                    </div>
                @else
                    <div class="empty-state">
                        <i class="fas fa-stream d-block mb-2" aria-hidden="true"></i>
                        មិនទាន់មានសកម្មភាពថ្មីៗទេ (No recent activity)
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
{{-- ======================= RECENT COURSES + QUICK ACTIONS ======================= --}}
<div class="row">
    <div class="col-xl-8">
        <div class="card dash-card h-100">
            <div class="dash-card-header">
                <h3 class="dash-card-title">
                    <i class="fas fa-book text-info" aria-hidden="true"></i>
                    {{ $isTeacherView ? 'វគ្គសិក្សារបស់ខ្ញុំ (My Courses)' : 'វគ្គសិក្សាថ្មីៗ (Recent Courses)' }}
                </h3>
                @if($can('courses.create'))
                <a href="{{ route('courses.create') }}" class="btn btn-sm btn-success">
                    <i class="fas fa-plus mr-1" aria-hidden="true"></i>បន្ថែមវគ្គសិក្សា
                </a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-hover dash-table mb-0">
                    <thead>
                        <tr>
                            <th>កូដ (Code)</th>
                            <th>ឈ្មោះវគ្គសិក្សា (Course Name)</th>
                            <th class="d-none d-md-table-cell">ប្រភេទ (Category)</th>
                            <th class="d-none d-sm-table-cell text-center">ម៉ូឌុល</th>
                            <th class="d-none d-lg-table-cell text-center">ចុះឈ្មោះ</th>
                            <th class="text-center">សកម្មភាព (Actions)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentCourses as $course)
                            <tr>
                                <td class="font-weight-bold text-primary">{{ $course->course_code }}</td>
                                <td>
                                    <span class="font-weight-600 text-dark">{{ $course->course_name }}</span>
                                    @if($course->visibility)
                                        <span class="badge badge-light border ml-1">{{ ucfirst($course->visibility) }}</span>
                                    @endif
                                </td>
                                <td class="d-none d-md-table-cell text-muted">
                                    {{ $course->category->category_name ?? 'N/A' }}
                                </td>
                                <td class="d-none d-sm-table-cell text-center">
                                    <span class="badge badge-secondary px-2 py-1">
                                        {{ $course->course_modules_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="d-none d-lg-table-cell text-center">
                                    <span class="badge badge-primary px-2 py-1">
                                        {{ $course->enrollments_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('courses.modules.index', $course->course_id) }}" class="btn btn-sm btn-outline-info" title="គ្រប់គ្រងម៉ូឌុល (Manage Modules)">
                                        <i class="fas fa-folder-open" aria-hidden="true"></i>
                                    </a>
                                    <a href="{{ route('courses.edit', $course->course_id) }}" class="btn btn-sm btn-outline-primary" title="កែប្រែវគ្គសិក្សា (Edit Course)">
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fas fa-book-reader fa-2x mb-2 d-block text-gray-300" aria-hidden="true"></i>
                                    មិនទាន់មានវគ្គសិក្សានៅឡើយទេ (No courses available)
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="dash-card-footer">
                <a href="{{ route('courses.index') }}" class="dash-link">
                    មើលវគ្គសិក្សាទាំងអស់ <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card dash-card h-100">
            <div class="dash-card-header">
                <h3 class="dash-card-title">
                    <i class="fas fa-bolt text-warning" aria-hidden="true"></i>
                    សកម្មភាពរហ័ស (Quick Actions)
                </h3>
            </div>
            <div class="card-body">
                <div class="quick-action-grid">
                    @php
                        $actions = [
                            ['perm' => 'courses.create', 'route' => 'courses.create', 'icon' => 'fa-plus-circle', 'tone' => 'primary', 'kh' => 'បន្ថែមវគ្គសិក្សា', 'en' => 'Add Course'],
                            ['perm' => 'contents.create', 'route' => 'lessons.create', 'icon' => 'fa-video', 'tone' => 'success', 'kh' => 'បង្កើតមេរៀន', 'en' => 'Create Lesson'],
                            ['perm' => 'students.create', 'route' => 'students.create', 'icon' => 'fa-user-plus', 'tone' => 'warning', 'kh' => 'បន្ថែមនិស្សិត', 'en' => 'Add Student'],
                            ['perm' => 'enrollments.view', 'route' => 'enrollments.index', 'icon' => 'fa-user-graduate', 'tone' => 'info', 'kh' => 'ការចុះឈ្មោះរៀន', 'en' => 'Enrollments'],
                            ['perm' => 'instructors.create', 'route' => 'teachers.create', 'icon' => 'fa-chalkboard-teacher', 'tone' => 'danger', 'kh' => 'បន្ថែមគ្រូបង្រៀន', 'en' => 'Add Teacher'],
                            ['perm' => 'categories.view', 'route' => 'course-categories.index', 'icon' => 'fa-tags', 'tone' => 'secondary', 'kh' => 'ប្រភេទវគ្គសិក្សា', 'en' => 'Course Categories'],
                            ['perm' => 'attendance.view', 'route' => 'attendances.index', 'icon' => 'fa-calendar-check', 'tone' => 'info', 'kh' => 'កត់វត្តមាន', 'en' => 'Attendance'],
                            ['perm' => 'grades.view', 'route' => 'scores.index', 'icon' => 'fa-star', 'tone' => 'warning', 'kh' => 'ពិន្ទុសិស្ស', 'en' => 'Scores'],
                        ];
                        $actions = array_slice(array_values(array_filter($actions, fn ($a) => $can($a['perm']))), 0, 6);
                    @endphp
                    @forelse($actions as $action)
                        <a href="{{ route($action['route']) }}" class="quick-action">
                            <span class="quick-action-icon qa-{{ $action['tone'] }}"><i class="fas {{ $action['icon'] }}" aria-hidden="true"></i></span>
                            <span class="quick-action-text">
                                <span class="quick-action-title">{{ $action['kh'] }}</span>
                                <span class="quick-action-sub">{{ $action['en'] }}</span>
                            </span>
                        </a>
                    @empty
                        <p class="text-muted mb-0">មិនមានសកម្មភាពសម្រាប់គណនីនេះទេ</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@push('styles')
<style>
    /* ================= Dashboard (presentation only) ================= */
    .content-header + .row ~ .row {
        margin-top: 1.25rem;
    }

    .dash-card {
        background: #fff;
        border: 1px solid #eef1f6;
        border-radius: 8px;
        box-shadow: 0 4px 16px rgba(16, 24, 40, .06);
        overflow: hidden;
    }

    .dash-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        min-height: 62px;
        padding: 16px 20px;
        background: #fff;
        border-bottom: 1px solid #eef1f6;
    }

    .dash-card-title {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        color: #22303f;
        font-size: 1rem;
        font-weight: 600;
        line-height: 1.6;
    }

    .dash-card-footer {
        padding: 12px 20px;
        text-align: center;
        background: #fbfcfe;
        border-top: 1px solid #eef1f6;
    }

    .dash-link {
        color: #0568a0;
        font-size: .88rem;
        font-weight: 600;
    }

    .dash-link:hover {
        color: #045280;
        text-decoration: none;
    }

    .dash-link:focus-visible,
    .kpi-footer:focus-visible,
    .mini-stat:focus-visible,
    .quick-action:focus-visible {
        outline: 2px solid #0568a0;
        outline-offset: 2px;
    }

    .dash-note {
        color: #8a94a6;
        font-size: .82rem;
        line-height: 1.6;
    }

    /* ---------- KPI cards ---------- */
    .kpi-card {
        display: flex;
        flex-direction: column;
    }

    .kpi-card {
        position: relative;
        transition: transform .12s ease, box-shadow .12s ease;
    }

    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(16, 24, 40, .09);
    }

    .kpi-card .card-body.kpi-body {
        display: flex;
        flex: 1 1 auto;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 20px 20px 16px;
    }

    .kpi-icon {
        display: flex;
        flex: 0 0 52px;
        align-items: center;
        justify-content: center;
        width: 52px;
        height: 52px;
        border-radius: 12px;
        font-size: 21px;
    }

    .kpi-icon-primary { background: #eef7fc; color: #0568a0; }
    .kpi-icon-info    { background: #e5f6fb; color: #0f7f9c; }

    .role-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        float: right;
        clear: right;
        margin-bottom: 6px;
        padding: 4px 12px;
        border-radius: 999px;
        font-size: .8rem;
        font-weight: 600;
    }
    .role-chip-admin   { background: #e6f1f8; color: #0568a0; }
    .role-chip-teacher { background: #fff4e0; color: #b45f06; }
    .role-chip + .breadcrumb { clear: right; }
    .kpi-icon-success { background: #e7f6ed; color: #1e7e45; }
    .kpi-icon-warning { background: #fdf3e3; color: #a26a09; }
    .kpi-icon-danger  { background: #fdeaea; color: #b3261e; }

    .kpi-titles {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .kpi-label {
        color: #22303f;
        font-size: .95rem;
        font-weight: 600;
    }

    .kpi-label-en {
        color: #8a94a6;
        font-size: .78rem;
    }

    .kpi-value {
        margin-top: 10px;
        color: #1f2b3a;
        font-size: 2.1rem;
        font-weight: 700;
        line-height: 1;
        letter-spacing: -.5px;
    }

    /* ---------- Top courses ranked list ---------- */
    .rank-list {
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .rank-item {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 12px 0;
        border-bottom: 1px dashed #eef1f6;
    }

    .rank-item:first-child { padding-top: 0; }
    .rank-item:last-child  { padding-bottom: 0; border-bottom: 0; }

    .rank-no {
        display: flex;
        flex: 0 0 30px;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        color: #5b6577;
        background: #f1f4f9;
        border-radius: 8px;
        font-size: .85rem;
        font-weight: 700;
    }

    .rank-no-top {
        color: #fff;
        background: #0568a0;
    }

    .rank-main {
        flex: 1 1 auto;
        min-width: 0;
    }

    .rank-row {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 6px;
    }

    .rank-name {
        overflow: hidden;
        color: #22303f;
        font-size: .92rem;
        font-weight: 600;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    a.rank-name:hover {
        color: #0568a0;
        text-decoration: none;
    }

    .rank-count {
        flex: 0 0 auto;
        color: #1f2b3a;
        white-space: nowrap;
    }

    .rank-count strong { font-size: 1rem; }
    .rank-count small  { color: #8a94a6; font-size: .76rem; }

    .rank-track {
        height: 8px;
        overflow: hidden;
        background: #eef1f6;
        border-radius: 999px;
    }

    .rank-bar {
        display: block;
        height: 100%;
        background: #0568a0;
        border-radius: 999px;
        transition: width .6s ease;
    }

    .rank-item:not(:first-child) .rank-bar {
        background: #5aa6d1;
    }

    .rank-code {
        display: inline-block;
        margin-top: 4px;
        color: #98a2b3;
        font-size: .74rem;
    }

    /* ---------- Completion split ---------- */
    .split-stats {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .split-stat {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        background: #fbfcfe;
        border: 1px solid #eef1f6;
        border-radius: 10px;
    }

    .split-dot {
        flex: 0 0 10px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
    }

    .split-dot-done { background: #28a745; }
    .split-dot-open { background: #cfd7e3; }

    .split-label {
        flex: 1 1 auto;
        color: #5b6577;
        font-size: .85rem;
        font-weight: 600;
    }

    .split-label em {
        margin-left: 4px;
        color: #98a2b3;
        font-size: .74rem;
        font-style: normal;
        font-weight: 500;
    }

    .split-value {
        color: #1f2b3a;
        font-size: 1rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .split-value small {
        color: #8a94a6;
        font-size: .76rem;
        font-weight: 500;
    }

    .kpi-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 18px;
        color: #5b6577;
        background: #fbfcfe;
        border-top: 1px solid #eef1f6;
        font-size: .84rem;
        font-weight: 600;
    }

    .kpi-footer:hover {
        color: #0568a0;
        background: #eef7fc;
        text-decoration: none;
    }

    /* ---------- Mini statistics ---------- */
    .mini-stat {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 15px 16px;
        color: inherit;
        background: #fff;
        border: 1px solid #eef1f6;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(16, 24, 40, .05);
        transition: transform .12s ease, box-shadow .12s ease;
    }

    .mini-stat:hover {
        color: inherit;
        text-decoration: none;
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(16, 24, 40, .09);
    }

    .mini-stat-icon {
        display: flex;
        flex: 0 0 38px;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 8px;
        font-size: 15px;
    }

    .mini-stat-body {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .mini-stat-value {
        color: #1f2b3a;
        font-size: 1.25rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .mini-stat-label {
        color: #5b6577;
        font-size: .82rem;
        font-weight: 600;
    }

    .mini-stat-label em {
        display: block;
        color: #98a2b3;
        font-size: .72rem;
        font-style: normal;
        font-weight: 500;
    }

    .bg-success-soft   { background: #e7f6ed; }
    .bg-info-soft      { background: #e5f6fb; }
    .bg-warning-soft   { background: #fdf3e3; }
    .bg-secondary-soft { background: #eef1f6; }
    .bg-danger-soft    { background: #fdeaea; }

    /* ---------- Charts ---------- */
    .chart-box {
        position: relative;
        width: 100%;
    }

    .chart-box-lg {
        height: 300px;
    }

    .chart-box-doughnut {
        height: 230px;
    }

    .chart-center {
        position: absolute;
        top: 50%;
        left: 50%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        text-align: center;
        transform: translate(-50%, -50%);
    }

    .chart-center-value {
        color: #1f2b3a;
        font-size: 1.6rem;
        font-weight: 700;
        line-height: 1.1;
    }

    .chart-center-label {
        color: #8a94a6;
        font-size: .78rem;
    }

    .chart-legend {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 8px;
    }

    .chart-legend-item {
        color: #5b6577;
        font-size: .84rem;
    }

    .chart-legend-item i {
        font-size: .6rem;
        vertical-align: middle;
    }

    /* ---------- Tables ---------- */
    .dash-table thead th {
        padding: 12px 16px;
        color: #7b8698;
        background: #f8fafc;
        border-top: 0;
        border-bottom: 1px solid #eef1f6;
        font-size: .8rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .dash-table tbody td {
        padding: 13px 16px;
        vertical-align: middle;
        border-top: 1px solid #f1f4f9;
    }

    .dash-table tbody tr:hover {
        background: #fafefc;
    }

    /* ---------- Recent activities ---------- */
    .activity-list {
        display: flex;
        flex-direction: column;
    }

    .activity-item {
        display: flex;
        gap: 12px;
        padding: 14px 0;
        color: inherit;
        border-bottom: 1px dashed #eef1f6;
    }

    .activity-item:last-child {
        padding-bottom: 0;
        border-bottom: 0;
    }

    .activity-item:hover {
        color: inherit;
        text-decoration: none;
    }

    .activity-item:hover .activity-title {
        color: #0568a0;
    }

    .activity-dot {
        display: flex;
        flex: 0 0 36px;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        font-size: 14px;
    }

    .activity-dot-primary { background: #eef7fc; color: #0568a0; }
    .activity-dot-success { background: #e7f6ed; color: #1e7e45; }
    .activity-dot-info    { background: #e5f6fb; color: #0f7f9c; }

    .activity-body {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .activity-title {
        color: #22303f;
        font-size: .9rem;
        font-weight: 600;
        word-break: break-word;
    }

    .activity-text {
        color: #5b6577;
        font-size: .82rem;
        line-height: 1.6;
        word-break: break-word;
    }

    .activity-time {
        color: #98a2b3;
        font-size: .76rem;
    }

    /* ---------- Quick actions ---------- */
    .quick-action-grid {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .quick-action {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        color: inherit;
        background: #fbfcfe;
        border: 1px solid #eef1f6;
        border-radius: 10px;
    }

    .quick-action:hover {
        color: inherit;
        text-decoration: none;
        background: #eef7fc;
        border-color: #d6ecf8;
    }

    .quick-action-icon {
        display: flex;
        flex: 0 0 36px;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        font-size: 14px;
    }

    .qa-primary   { background: #eef7fc; color: #0568a0; }
    .qa-info      { background: #e5f6fb; color: #0f7f9c; }
    .qa-success   { background: #e7f6ed; color: #1e7e45; }
    .qa-warning   { background: #fdf3e3; color: #a26a09; }
    .qa-danger    { background: #fdeaea; color: #b3261e; }
    .qa-secondary { background: #eef1f6; color: #5b6577; }

    .quick-action-text {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .quick-action-title {
        color: #22303f;
        font-size: .88rem;
        font-weight: 600;
    }

    .quick-action-sub {
        color: #98a2b3;
        font-size: .74rem;
    }

    /* ---------- Shared bits ---------- */
    .avatar-circle {
        display: flex;
        flex: 0 0 38px;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        font-size: 13px;
    }

    .bg-primary-soft {
        background-color: #eef7fc;
        color: #0568a0;
    }

    .font-weight-600 {
        font-weight: 600;
    }

    .empty-state {
        padding: 28px 16px;
        color: #8a94a6;
        text-align: center;
        background: #fbfcfe;
        border: 1px dashed #dbe3ee;
        border-radius: 10px;
        font-size: .88rem;
    }

    .empty-state i {
        color: #c3ccda;
        font-size: 26px;
    }

    /* ---------- Responsive ---------- */
    @media (max-width: 1199.98px) {
        .mini-stat {
            margin-bottom: 0;
        }
    }

    @media (max-width: 991.98px) {
        .chart-box-lg {
            height: 320px;
        }
    }

    @media (max-width: 575.98px) {
        .kpi-card .card-body {
            padding: 14px 14px 10px;
        }

        .kpi-icon {
            flex: 0 0 40px;
            width: 40px;
            height: 40px;
            font-size: 16px;
        }

        .kpi-value {
            font-size: 1.5rem;
        }

        .kpi-label {
            font-size: .85rem;
        }

        .kpi-label-en,
        .mini-stat-label em {
            font-size: .7rem;
        }

        .kpi-footer {
            padding: 9px 14px;
            font-size: .78rem;
        }

        .mini-stat {
            gap: 9px;
            padding: 11px 12px;
        }

        .mini-stat-icon {
            flex: 0 0 32px;
            width: 32px;
            height: 32px;
            font-size: 13px;
        }

        .mini-stat-value {
            font-size: 1.05rem;
        }

        .mini-stat-label {
            font-size: .75rem;
        }

        .dash-card-header {
            padding: 12px 14px;
        }

        .dash-card-title {
            font-size: .92rem;
        }

        .chart-box-lg {
            height: 280px;
        }

        .chart-box-doughnut {
            height: 200px;
        }

        .dash-table thead th,
        .dash-table tbody td {
            padding: 10px 12px;
        }

        .dash-card-footer {
            padding: 10px 14px;
        }
    }
</style>
@endpush
@push('scripts')
<script src="{{ asset('backend/plugins/chart.js/Chart.min.js') }}"></script>
<script>
    (function () {
        if (typeof Chart === 'undefined') {
            return;
        }

        var tooltipStyle = {
            backgroundColor: 'rgba(33, 43, 54, .92)',
            displayColors: false,
            cornerRadius: 4
        };

        /* Completion rate split (existing $totalEnrollments + $completionRate) */
        var completionCanvas = document.getElementById('completionChart');

        if (completionCanvas) {
            new Chart(completionCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['បានបញ្ចប់ (Completed)', 'កំពុងសិក្សា (In progress)'],
                    datasets: [{
                        data: [{{ $completedRate }}, {{ $remainingRate }}],
                        backgroundColor: ['#28a745', '#e9edf3'],
                        hoverBackgroundColor: ['#218838', '#dde3ec'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutoutPercentage: 70,
                    legend: { display: false },
                    tooltips: Object.assign({}, tooltipStyle, {
                        callbacks: {
                            label: function (item, data) {
                                return data.labels[item.index] + ': ' + data.datasets[0].data[item.index] + '%';
                            }
                        }
                    })
                }
            });
        }
    })();
</script>
@endpush

