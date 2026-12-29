@extends('layouts.master')

@section('title', __('ផ្ទាំងគ្រប់គ្រង | LMS'))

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

    /* Friendly date label used by the activity feed. */
    $activityDate = function ($date) {
        if (empty($date)) {
            return '';
        }

        $moment = $date instanceof \Carbon\CarbonInterface ? $date : \Carbon\Carbon::parse($date);

        if ($moment->isToday()) {
            return __('ថ្ងៃនេះ ') . $moment->format('H:i');
        }

        if ($moment->isYesterday()) {
            return __('ម្សិលមិញ ') . $moment->format('H:i');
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
            'message' => __('បានចុះឈ្មោះចូលវគ្គសិក្សា'),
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
            'message' => __('សិស្សថ្មីត្រូវបានចុះឈ្មោះក្នុងប្រព័ន្ធ'),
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
            'message' => __('វគ្គសិក្សាថ្មីត្រូវបានបង្កើត'),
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
<div class="lms-dashboard">
<div class="content-header px-0">
    <div class="row align-items-center">
        <div class="col-lg-7">
            <h1 class="m-0">{{ $isTeacherView ? __('សួស្តី ').auth()->user()->name : __('ផ្ទាំងគ្រប់គ្រងព័ត៌មានទូទៅ') }}</h1>
            <p class="text-muted mb-0">{{ $isTeacherView ? __('ទិដ្ឋភាពទូទៅនៃវគ្គសិក្សាដែលអ្នកបង្រៀន') : __('ទិដ្ឋភាពទូទៅនៃប្រព័ន្ធគ្រប់គ្រងការសិក្សា') }}</p>
        </div>
        <div class="col-lg-5 dash-header-side">
            <span class="badge badge-{{ $isTeacherView ? 'warning' : 'primary' }} dash-role">
                <i class="fas {{ $isTeacherView ? 'fa-chalkboard-teacher' : 'fa-user-shield' }} mr-1" aria-hidden="true"></i>{{ $isTeacherView ? __('គ្រូបង្រៀន') : __('អ្នកគ្រប់គ្រង') }}
            </span>
            @if(auth()->user()->hasRole(['teacher','instructor']))
                <a class="btn btn-primary" href="{{ route('collaboration') }}"><i class="fas fa-laptop-house" aria-hidden="true"></i> {{ __('ថ្នាក់អនឡាញ') }}</a>
            @endif
        </div>
    </div>
</div>

@php
    $kpis = $isTeacherView
        ? [
            ['icon' => 'fa-book-open', 'tone' => 'info', 'kh' => __('វគ្គសិក្សារបស់ខ្ញុំ'), 'value' => $totalCourses, 'perm' => 'courses.view', 'route' => 'courses.index', 'more' => __('មើលវគ្គសិក្សា')],
            ['icon' => 'fa-user-graduate', 'tone' => 'success', 'kh' => __('សិស្សរបស់ខ្ញុំ'), 'value' => $totalStudents, 'perm' => 'students.view', 'route' => 'students.index', 'more' => __('មើលបញ្ជីសិស្ស')],
            ['icon' => 'fa-clipboard-check', 'tone' => 'danger', 'kh' => __('រង់ចាំដាក់ពិន្ទុ'), 'value' => $toGrade, 'perm' => 'grades.view', 'route' => 'scores.index', 'more' => __('ដាក់ពិន្ទុ')],
        ]
        : [
            ['icon' => 'fa-user-graduate', 'tone' => 'info', 'kh' => __('សិស្សសរុប'), 'value' => $totalStudents, 'perm' => 'students.view', 'route' => 'students.index', 'more' => __('មើលបញ្ជីសិស្ស')],
            ['icon' => 'fa-chalkboard-teacher', 'tone' => 'success', 'kh' => __('គ្រូបង្រៀនសរុប'), 'value' => $totalTeachers, 'perm' => 'instructors.view', 'route' => 'teachers.index', 'more' => __('មើលបញ្ជីគ្រូ')],
            ['icon' => 'fa-book-open', 'tone' => 'warning', 'kh' => __('វគ្គសិក្សាសរុប'), 'value' => $totalCourses, 'perm' => 'courses.view', 'route' => 'courses.index', 'more' => __('មើលវគ្គសិក្សា')],
            ['icon' => 'fa-user-check', 'tone' => 'danger', 'kh' => __('ការចុះឈ្មោះរៀន'), 'value' => $totalEnrollments, 'perm' => 'enrollments.view', 'route' => 'enrollments.index', 'more' => __('គ្រប់គ្រងការចុះឈ្មោះ')],
        ];

    $miniStats = $isTeacherView
        ? [
            ['icon' => 'fa-check-circle', 'tone' => 'success', 'kh' => __('វគ្គសកម្ម'), 'value' => $activeCourses, 'perm' => 'courses.view', 'route' => 'courses.index'],
            ['icon' => 'fa-layer-group', 'tone' => 'info', 'kh' => __('ម៉ូឌុល'), 'value' => $totalModules, 'perm' => 'courses.view', 'route' => 'courses.index'],
            ['icon' => 'fa-play-circle', 'tone' => 'primary', 'kh' => __('មេរៀន'), 'value' => $totalLessons, 'perm' => 'courses.view', 'route' => 'courses.index'],
            ['icon' => 'fa-tasks', 'tone' => 'warning', 'kh' => __('កិច្ចការផ្ទះ'), 'value' => $totalHomework, 'perm' => null, 'route' => null],
            ['icon' => 'fa-question-circle', 'tone' => 'secondary', 'kh' => __('កម្រងសំណួរ'), 'value' => $totalQuizzes, 'perm' => null, 'route' => null],
            ['icon' => 'fa-graduation-cap', 'tone' => 'danger', 'kh' => __('អត្រាបញ្ចប់'), 'value' => $completionRate . '%', 'perm' => 'progress.view', 'route' => 'scores.index'],
        ]
        : [
            ['icon' => 'fa-check-circle', 'tone' => 'success', 'kh' => __('វគ្គសកម្ម'), 'value' => $activeCourses, 'perm' => 'courses.view', 'route' => 'courses.index'],
            ['icon' => 'fa-play-circle', 'tone' => 'primary', 'kh' => __('មេរៀន'), 'value' => $totalLessons, 'perm' => 'courses.view', 'route' => 'courses.index'],
            ['icon' => 'fa-layer-group', 'tone' => 'info', 'kh' => __('ម៉ូឌុល'), 'value' => $totalModules, 'perm' => 'courses.view', 'route' => 'courses.index'],
            ['icon' => 'fa-tags', 'tone' => 'warning', 'kh' => __('ប្រភេទវគ្គ'), 'value' => $totalCategories, 'perm' => 'categories.view', 'route' => 'course-categories.index'],
            ['icon' => 'fa-university', 'tone' => 'secondary', 'kh' => __('មហាវិទ្យាល័យ'), 'value' => $totalFaculties, 'perm' => 'academics.view', 'route' => 'faculties.index'],
            ['icon' => 'fa-sitemap', 'tone' => 'danger', 'kh' => __('ដេប៉ាតឺម៉ង់'), 'value' => $totalDepartments, 'perm' => 'academics.view', 'route' => 'departments.index'],
        ];

    $actions = array_slice(array_values(array_filter([
        ['perm' => 'courses.create', 'route' => 'courses.create', 'icon' => 'fa-plus-circle', 'tone' => 'primary', 'kh' => __('បន្ថែមវគ្គសិក្សា')],
        ['perm' => 'contents.create', 'route' => 'lessons.create', 'icon' => 'fa-video', 'tone' => 'success', 'kh' => __('បង្កើតមេរៀន')],
        ['perm' => 'students.create', 'route' => 'students.create', 'icon' => 'fa-user-plus', 'tone' => 'info', 'kh' => __('បន្ថែមនិស្សិត')],
        ['perm' => 'enrollments.view', 'route' => 'enrollments.index', 'icon' => 'fa-user-check', 'tone' => 'danger', 'kh' => __('ការចុះឈ្មោះ')],
        ['perm' => 'instructors.create', 'route' => 'teachers.create', 'icon' => 'fa-chalkboard-teacher', 'tone' => 'success', 'kh' => __('បន្ថែមគ្រូ')],
        ['perm' => 'categories.view', 'route' => 'course-categories.index', 'icon' => 'fa-tags', 'tone' => 'secondary', 'kh' => __('ប្រភេទវគ្គ')],
        ['perm' => 'grades.view', 'route' => 'scores.index', 'icon' => 'fa-star', 'tone' => 'primary', 'kh' => __('ពិន្ទុសិស្ស')],
    ], fn ($a) => $can($a['perm']))), 0, 6);

    $statusBadge = [
        'completed' => ['success', __('បញ្ចប់')], 'studying' => ['info', __('កំពុងសិក្សា')], 'active' => ['info', __('កំពុងសិក្សា')],
        'dropped' => ['danger', __('បោះបង់')], 'cancelled' => ['danger', __('បោះបង់')],
    ];
    $visibilityLabel = ['public' => __('សាធារណៈ'), 'private' => __('ឯកជន'), 'university_students' => __('និស្សិតសាកលវិទ្យាល័យ')];
@endphp

{{-- Key statistics --}}
<div class="row">
    @foreach($kpis as $kpi)
        <div class="{{ $isTeacherView ? 'col-md-4' : 'col-xl-3 col-6' }}">
            <div class="small-box bg-{{ $kpi['tone'] }}">
                <div class="inner">
                    <h3>{{ number_format($kpi['value']) }}</h3>
                    <p>{{ $kpi['kh'] }}</p>
                </div>
                <div class="icon"><i class="fas {{ $kpi['icon'] }}" aria-hidden="true"></i></div>
                @if($can($kpi['perm']))
                    <a href="{{ route($kpi['route']) }}" class="small-box-footer">{{ $kpi['more'] }} <i class="fas fa-arrow-circle-right" aria-hidden="true"></i></a>
                @endif
            </div>
        </div>
    @endforeach
</div>

@if($isTeacherView && ! empty($workspace))
    @include('dashboard._teacher-workspace', ['workspace' => $workspace])
@endif

{{-- Secondary statistics --}}
<div class="row">
    @foreach($miniStats as $stat)
        @php $statLink = $stat['route'] && $can($stat['perm']) ? route($stat['route']) : null; @endphp
        <div class="col-md-4 col-6">
            <{{ $statLink ? 'a' : 'div' }} @if($statLink) href="{{ $statLink }}" @endif class="info-box">
                <span class="info-box-icon bg-{{ $stat['tone'] }}"><i class="fas {{ $stat['icon'] }}" aria-hidden="true"></i></span>
                <span class="info-box-content">
                    <span class="info-box-text">{{ $stat['kh'] }}</span>
                    <span class="info-box-number">{{ is_numeric($stat['value']) ? number_format($stat['value']) : $stat['value'] }}</span>
                </span>
            </{{ $statLink ? 'a' : 'div' }}>
        </div>
    @endforeach
</div>

{{-- Main column + side column --}}
<div class="row">
    <div class="col-xl-8">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-chart-bar mr-1" aria-hidden="true"></i> {{ $isTeacherView ? __('ចំនួនសិស្សតាមវគ្គ') : __('វគ្គសិក្សាពេញនិយម') }}</h3>
                <div class="card-tools">
                    @if($can('courses.view'))<a href="{{ route('courses.index') }}" class="btn btn-tool">{{ __('ទាំងអស់') }}</a>@endif
                    <button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="{{ __('បង្រួម ឬពង្រីក') }}"><i class="fas fa-minus" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="card-body">
                @forelse($popularCourses as $course)
                    @php
                        $count = (int) $course->enrollments_count;
                        $width = $maxEnrollments > 0 ? round($count / $maxEnrollments * 100) : 0;
                    @endphp
                    <div class="progress-group">
                        <div class="dash-progress-label">
                            @if($can('courses.view'))
                                <a href="{{ route('courses.modules.index', $course->course_id) }}">{{ $course->course_name }}</a>
                            @else
                                <span>{{ $course->course_name }}</span>
                            @endif
                            <span class="text-nowrap"><b>{{ number_format($count) }}</b> {{ __('នាក់') }}</span>
                        </div>
                        <div class="progress progress-sm"><div class="progress-bar bg-primary" style="width: {{ $width }}%"></div></div>
                    </div>
                @empty
                    <p class="dash-empty"><i class="fas fa-chart-bar" aria-hidden="true"></i>{{ __('មិនទាន់មានវគ្គសិក្សាទេ') }}</p>
                @endforelse
            </div>
        </div>
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-user-clock mr-1" aria-hidden="true"></i> {{ __('ការចុះឈ្មោះថ្មីៗ') }}</h3>
                <div class="card-tools">
                    @if($can('enrollments.view'))<a href="{{ route('enrollments.index') }}" class="btn btn-tool">{{ __('ទាំងអស់') }}</a>@endif
                    <button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="{{ __('បង្រួម ឬពង្រីក') }}"><i class="fas fa-minus" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover dash-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('សិស្ស') }}</th>
                            <th scope="col">{{ __('វគ្គសិក្សា') }}</th>
                            <th scope="col" class="d-none d-md-table-cell">{{ __('កាលបរិច្ឆេទ') }}</th>
                            <th scope="col">{{ __('ស្ថានភាព') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentEnrollments as $enrollment)
                            @php
                                $status = strtolower($enrollment->status ?? 'studying');
                                [$tone, $label] = $statusBadge[$status] ?? ['warning', ucfirst($status)];
                                $enrolledAt = $enrollment->enrollment_date ? \Carbon\Carbon::parse($enrollment->enrollment_date) : $enrollment->created_at;
                            @endphp
                            <tr>
                                <td>
                                    <b class="d-block">{{ $studentName($enrollment->student) }}</b>
                                    <small class="text-muted">{{ $enrollment->student->student_code ?? '' }}</small>
                                </td>
                                <td>
                                    <span class="d-block">{{ $enrollment->course->course_name ?? 'N/A' }}</span>
                                    <small class="text-muted">{{ $enrollment->course->course_code ?? '' }}</small>
                                </td>
                                <td class="d-none d-md-table-cell text-nowrap">{{ $enrolledAt?->format('d/m/Y') ?? '—' }}</td>
                                <td><span class="badge badge-{{ $tone }}">{{ $label }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><p class="dash-empty"><i class="fas fa-inbox" aria-hidden="true"></i>{{ __('មិនទាន់មានការចុះឈ្មោះទេ') }}</p></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-book mr-1" aria-hidden="true"></i> {{ $isTeacherView ? __('វគ្គសិក្សារបស់ខ្ញុំ') : __('វគ្គសិក្សាថ្មីៗ') }}</h3>
                <div class="card-tools">
                    @if($can('courses.view'))<a href="{{ route('courses.index') }}" class="btn btn-tool">{{ __('ទាំងអស់') }}</a>@endif
                    <button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="{{ __('បង្រួម ឬពង្រីក') }}"><i class="fas fa-minus" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover dash-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('វគ្គសិក្សា') }}</th>
                            <th scope="col" class="d-none d-md-table-cell">{{ __('ប្រភេទ') }}</th>
                            <th scope="col" class="d-none d-sm-table-cell text-center">{{ __('ម៉ូឌុល') }}</th>
                            <th scope="col" class="d-none d-sm-table-cell text-center">{{ __('សិស្ស') }}</th>
                            <th scope="col" class="text-right">{{ __('សកម្មភាព') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentCourses as $course)
                            <tr>
                                <td>
                                    <b class="d-block">{{ $course->course_name }}</b>
                                    <small class="text-muted">{{ $course->course_code }}@if($course->visibility) · {{ $visibilityLabel[$course->visibility] ?? $course->visibility }}@endif</small>
                                </td>
                                <td class="d-none d-md-table-cell">{{ $course->category->category_name ?? '—' }}</td>
                                <td class="d-none d-sm-table-cell text-center">{{ $course->course_modules_count ?? 0 }}</td>
                                <td class="d-none d-sm-table-cell text-center">{{ $course->enrollments_count ?? 0 }}</td>
                                <td class="text-right text-nowrap">
                                    @if($can('courses.view'))<a href="{{ route('courses.modules.index', $course->course_id) }}" class="btn btn-sm btn-default" title="{{ __('ម៉ូឌុល') }}" aria-label="{{ __('ម៉ូឌុលនៃ') }} {{ $course->course_name }}"><i class="fas fa-folder-open" aria-hidden="true"></i></a>@endif
                                    @if($can('courses.update'))<a href="{{ route('courses.edit', $course->course_id) }}" class="btn btn-sm btn-default" title="{{ __('កែប្រែ') }}" aria-label="{{ __('កែប្រែ') }} {{ $course->course_name }}"><i class="fas fa-edit" aria-hidden="true"></i></a>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><p class="dash-empty"><i class="fas fa-book-reader" aria-hidden="true"></i>{{ __('មិនទាន់មានវគ្គសិក្សាទេ') }}</p></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-chart-pie mr-1" aria-hidden="true"></i> {{ __('អត្រាបញ្ចប់ការសិក្សា') }}</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="{{ __('បង្រួម ឬពង្រីក') }}"><i class="fas fa-minus" aria-hidden="true"></i></button>
                </div>
            </div>
            @if($totalEnrollments > 0)
                <div class="card-body">
                    <div class="dash-chart">
                        <canvas id="completionChart" role="img" aria-label="{{ __('អត្រាបញ្ចប់ការសិក្សា') }} {{ $completedRate }}%"></canvas>
                        <div class="dash-chart-center"><b>{{ $completedRate }}%</b><span>{{ __('បានបញ្ចប់') }}</span></div>
                    </div>
                </div>
                <div class="card-footer p-0">
                    <ul class="nav flex-column">
                        <li class="nav-item dash-legend"><span><i class="fas fa-circle text-success mr-2" aria-hidden="true"></i>{{ __('បានបញ្ចប់') }}</span><b>{{ number_format($completedEnrollments) }}</b></li>
                        <li class="nav-item dash-legend"><span><i class="fas fa-circle dash-open mr-2" aria-hidden="true"></i>{{ __('មិនទាន់បញ្ចប់') }}</span><b>{{ number_format($openEnrollments) }}</b></li>
                    </ul>
                </div>
            @else
                <div class="card-body"><p class="dash-empty"><i class="fas fa-chart-pie" aria-hidden="true"></i>{{ __('មិនទាន់មានការចុះឈ្មោះទេ') }}</p></div>
            @endif
        </div>
        <div class="card card-outline card-warning">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-bolt mr-1" aria-hidden="true"></i> {{ __('សកម្មភាពរហ័ស') }}</h3>
            </div>
            <div class="card-body dash-actions">
                @forelse($actions as $action)
                    <a href="{{ route($action['route']) }}" class="btn btn-app"><i class="fas {{ $action['icon'] }} text-{{ $action['tone'] }}" aria-hidden="true"></i> {{ $action['kh'] }}</a>
                @empty
                    <p class="text-muted mb-0">{{ __('មិនមានសកម្មភាពសម្រាប់គណនីនេះទេ') }}</p>
                @endforelse
            </div>
        </div>
        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-stream mr-1" aria-hidden="true"></i> {{ __('សកម្មភាពថ្មីៗ') }}</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="{{ __('បង្រួម ឬពង្រីក') }}"><i class="fas fa-minus" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="card-body p-0">
                <ul class="products-list product-list-in-card">
                    @forelse($activities as $activity)
                        <li class="item dash-activity">
                            <span class="dash-activity-icon bg-{{ $activity['tone'] }}"><i class="{{ $activity['icon'] }}" aria-hidden="true"></i></span>
                            <div>
                                @if($activity['url'])<a href="{{ $activity['url'] }}" class="product-title">{{ $activity['title'] }}</a>@else<span class="product-title">{{ $activity['title'] }}</span>@endif
                                <span class="d-block">{{ $activity['message'] }} {{ $activity['subject'] }}</span>
                                <small class="text-muted"><i class="far fa-clock" aria-hidden="true"></i> {{ $activityDate($activity['at']) }}</small>
                            </div>
                        </li>
                    @empty
                        <li class="item"><p class="dash-empty"><i class="fas fa-stream" aria-hidden="true"></i>{{ __('មិនទាន់មានសកម្មភាពថ្មីៗទេ') }}</p></li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
@push('styles')
<style>
    /* Small additions on top of AdminLTE's own small-box, info-box, card and btn-app. */
    .lms-dashboard .content-header { padding-top: .25rem; }
    .lms-dashboard .content-header p { line-height: 1.7; }
    .dash-header-side { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: .75rem; }
    .dash-role { padding: .45rem .75rem; font-size: .85rem; line-height: 1.5; }
    .lms-dashboard .small-box h3 { color: inherit; }
    .lms-dashboard .small-box p { font-size: 1.05rem; line-height: 1.7; margin-bottom: 0; }
    .lms-dashboard .info-box { color: inherit; }
    .lms-dashboard a.info-box:hover { background: #edf5ff; }
    .lms-dashboard .info-box-text { line-height: 1.7; white-space: normal; }
    .lms-dashboard .info-box-number { margin-top: 0; font-size: 1.25rem; }
    /* Teacher cards that share a row end at the same height. */
    .dash-col { display: flex; }
    .dash-col > .card { flex: 1 1 auto; min-width: 0; }
    .lms-dashboard .card { border-radius: var(--ui-radius) !important; overflow: hidden; }
    .lms-dashboard .card-outline.card-primary { border-top: 3px solid var(--primary) !important; }
    .lms-dashboard .card-outline.card-info { border-top: 3px solid var(--info) !important; }
    .lms-dashboard .card-outline.card-success { border-top: 3px solid var(--success) !important; }
    .lms-dashboard .card-outline.card-warning { border-top: 3px solid var(--warning) !important; }
    .lms-dashboard .card-outline.card-danger { border-top: 3px solid var(--danger) !important; }
    .lms-dashboard .products-list > .item { padding: .75rem 1.25rem; }
    .lms-dashboard .btn-sm { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; }
    .lms-dashboard .card-title { line-height: 1.7; }
    .lms-dashboard .btn-tool { min-height: 0; color: var(--ui-muted); }
    .dash-progress-label { display: flex; justify-content: space-between; gap: 1rem; margin-bottom: .35rem; }
    .dash-progress-label a { color: inherit; }
    .dash-progress-label a:hover { color: var(--ui-primary); }
    .lms-dashboard .progress-group { margin-bottom: 1.25rem; }
    .lms-dashboard .progress-group:last-child { margin-bottom: 0; }
    .dash-chart { position: relative; height: 200px; }
    .dash-chart-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; }
    .dash-chart-center b { font-size: 1.6rem; line-height: 1.2; }
    .dash-chart-center span { color: var(--ui-muted); font-size: .85rem; }
    .dash-legend { display: flex; justify-content: space-between; padding: .6rem 1.25rem; }
    .dash-legend + .dash-legend { border-top: 1px solid var(--ui-line); }
    .dash-open { color: #adb5bd; }
    .dash-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-content: start; gap: .75rem; }
    .lms-dashboard .btn-app { display: flex; flex-direction: column; align-items: center; justify-content: center; height: auto; min-width: 0; margin: 0; padding: .9rem .5rem; color: var(--ui-ink); font-size: .9rem; line-height: 1.6; white-space: normal; }
    .lms-dashboard .btn-app > i { margin-bottom: .35rem; }
    .dash-activity { display: flex; gap: .75rem; }
    .dash-activity > div { min-width: 0; overflow-wrap: anywhere; line-height: 1.6; }
    .dash-activity-icon { display: grid; place-items: center; flex: 0 0 2.25rem; height: 2.25rem; border-radius: 50%; font-size: .85rem; }
    .dash-empty { margin: 0; padding: 1.5rem 1rem; color: var(--ui-muted); text-align: center; }
    .dash-empty i { display: block; margin-bottom: .5rem; font-size: 1.5rem; }
    @media (max-width: 991.98px) { .dash-header-side { justify-content: flex-start; margin-top: .75rem; } }
    @media (max-width: 575.98px) {
        .lms-dashboard .info-box-icon { width: 44px; font-size: 1.1rem; }
        .lms-dashboard .small-box { text-align: left; }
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
                    labels: [@js(__('បានបញ្ចប់ (Completed)')), @js(__('កំពុងសិក្សា (In progress)'))],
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
