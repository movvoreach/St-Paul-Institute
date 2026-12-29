@extends('layouts.master')

@section('title', __('ការចុះឈ្មោះ | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<style>
    .enr-page .lms-stat { text-decoration: none; }
    .enr-page .lms-stat[aria-current] { box-shadow: inset 0 -3px var(--ui-primary), var(--ui-shadow); }
    .enr-page .lms-stat:focus-visible { outline: 2px solid var(--ui-primary); }
    .enr-page .lms-filter .field { flex: 1 1 12rem; }
    .enr-page .lms-filter .form-control { height: 42px; }
    .enr-check { display: flex; align-items: center; gap: .5rem; min-height: 42px; }
    .enr-check input { width: 1rem; height: 1rem; }
    .enr-tools, .enr-footer { display: flex; align-items: center; flex-wrap: wrap; gap: .6rem; }
    .enr-footer { justify-content: space-between; padding: .85rem 1.25rem; border-top: 1px solid #eef2f6; }
    .enr-footer .pagination { flex-wrap: wrap; margin: 0; }
    .enr-page .table-responsive { margin: 0; }
    .enr-page .table :is(th,td) { vertical-align: middle; white-space: nowrap; }
    .enr-page .table thead th { background: #f8fafc; }
    .enr-page .table td.enr-course { min-width: 13rem; white-space: normal; overflow-wrap: anywhere; }
    .enr-page .enr-sub { color: #64748b; font-size: .85rem; }
    .enr-page .enr-delete { width: 38px; padding: 0; justify-content: center; }
    .enr-page .enr-missing { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
    .enr-page .enr-status { width: auto; font-size: .85rem; font-weight: 600; }
    .enr-page select.enr-status { height: 36px; padding-block: 0; }
    .enr-page span.enr-status { display: inline-block; white-space: nowrap; padding: .2rem .65rem; border-radius: 1rem; }
    .enr-page .enr-status.review { color: #92400e; background-color: #fef3c7; }
    .enr-page .enr-status.studying { color: #075b99; background-color: #eaf4ff; }
    .enr-page .enr-status.completed { color: #156641; background-color: #e1f7eb; }
    .enr-page .enr-status.dropped { color: #ac2634; background-color: #fff0f1; }
    .enr-page .enr-status option { color: #212529; background: white; }
    :is(#createModal,#classModal) .modal-body { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 1rem; }
    :is(#createModal,#classModal) .modal-body > :is(.alert,.form-group) { margin: 0; min-width: 0; }
    :is(#createModal,#classModal) .modal-body > :is(.alert,.enr-note) { grid-column: 1 / -1; }
    @media (max-width: 767.98px) {
        .enr-page .lms-filter .field { flex-basis: 100%; }
        .enr-tools { width: 100%; }
        .enr-tools .btn-lms { flex: 1; }
        :is(#createModal,#classModal) .modal-body { grid-template-columns: minmax(0,1fr); }
    }
</style>
@endpush

@section('content')
<div class="lms-page enr-page">
    @include('partials.lms.head', [
        'icon' => 'fa-clipboard-list', 'title' => __('ការចុះឈ្មោះ'),
        'subtitle' => __('គ្រប់គ្រងការចុះឈ្មោះតាមវគ្គសិក្សា និងឆមាស (Enrollments)'),
    ])
    @php
        $statusLabels = ['studying' => __('កំពុងសិក្សា'), 'completed' => __('បញ្ចប់'), 'dropped' => __('បោះបង់')];
        $chipUrl = fn ($st) => route('enrollments.index', array_filter(['status' => $st] + \Illuminate\Support\Arr::except($filters, ['status', 'page'])));
        $cards = [
            '' => [__('ទាំងអស់'), 'info', 'fa-clipboard-list'],
            'studying' => [$statusLabels['studying'], 'hero', 'fa-book-open'],
            'completed' => [$statusLabels['completed'], 'ok', 'fa-check-circle'],
            'dropped' => [$statusLabels['dropped'], 'bad', 'fa-user-minus'],
        ];
    @endphp
    <nav class="lms-stats" aria-label="{{ __('ស្ថានភាពចុះឈ្មោះ') }}">
        @foreach($cards as $key => [$label, $tone, $icon])
            <a class="lms-stat {{ $tone }}" href="{{ $chipUrl($key) }}"
               @if(($filters['status'] ?? '') === $key) aria-current="page" @endif>
                <span class="ico"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>
                <div class="label">{{ $label }}</div>
                <div class="value">{{ number_format($key === '' ? $statusCounts->sum() : ($statusCounts[$key] ?? 0)) }}</div>
            </a>
        @endforeach
    </nav>

    @if (($needsTermReview ?? 0) > 0)
        <div class="lms-readonly enr-missing mb-3">
            <i class="fas fa-info-circle" aria-hidden="true"></i>
            <span>{{ __('ការចុះឈ្មោះ') }} <b>{{ $needsTermReview }}</b> {{ __('មិនទាន់ភ្ជាប់នឹងឆ្នាំសិក្សា ឬឆមាស') }}</span>
            @perm('enrollments.update')<a href="{{ route('enrollments.terms') }}" class="btn-lms-soft">{{ __('ពិនិត្យឥឡូវ') }}</a>@endperm
        </div>
    @endif

    <form method="GET" class="lms-card lms-filter">
        @if(!empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="field">
            <label for="enr-search">{{ __('និស្សិត') }}</label>
            <input type="search" id="enr-search" name="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ឈ្មោះ ឬអត្តលេខ') }}">
        </div>
        <div class="field">
            <label for="enr-course">{{ __('វគ្គសិក្សា') }}</label>
            <select name="course_id" class="form-control" id="enr-course">
                <option value="">{{ __('វគ្គសិក្សាទាំងអស់') }}</option>
                @foreach ($courses as $c)<option value="{{ $c->course_id }}" @selected(($filters['course_id'] ?? null) == $c->course_id)>{{ $c->course_code }} — {{ $c->course_name }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="enr-semester">{{ __('ឆមាស') }}</label>
            <select name="semester_id" class="form-control" id="enr-semester">
                <option value="">{{ __('ឆមាសទាំងអស់') }}</option>
                @foreach ($semesters as $sem)<option value="{{ $sem->semester_id }}" @selected(($filters['semester_id'] ?? null) == $sem->semester_id)>{{ $sem->label }}</option>@endforeach
            </select>
        </div>
        <label class="enr-check"><input type="checkbox" name="term" value="missing" @checked(($filters['term'] ?? null) === 'missing')> {{ __('ខ្វះឆ្នាំ/ឆមាស') }}</label>
        <div class="enr-tools">
            <button class="btn-lms" type="submit"><i class="fas fa-search" aria-hidden="true"></i> {{ __('ស្វែងរក') }}</button>
            @if(array_filter($filters))<a href="{{ route('enrollments.index') }}" class="btn-lms-soft">{{ __('សម្អាត') }}</a>@endif
        </div>
    </form>

    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="enrollments-title"><i class="fas fa-clipboard-list text-primary" aria-hidden="true"></i> {{ __('បញ្ជីការចុះឈ្មោះ') }}</h3>
            @perm('enrollments.create')
                <div class="enr-tools">
                    <button type="button" class="btn-lms-soft" data-toggle="modal" data-target="#classModal">
                        <i class="fas fa-users" aria-hidden="true"></i> {{ __('ចុះឈ្មោះជាក្រុម') }}
                    </button>
                    <button type="button" class="btn-lms" data-toggle="modal" data-target="#createModal">
                        <i class="fas fa-plus" aria-hidden="true"></i> {{ __('ចុះឈ្មោះថ្មី') }}
                    </button>
                </div>
            @endperm
        </div>
        <div class="table-responsive">
            <table class="table table-hover w-100 mb-0" aria-labelledby="enrollments-title">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ល.រ') }}</th>
                        <th scope="col">{{ __('កូដ') }}</th>
                        <th scope="col">{{ __('និស្សិត') }}</th>
                        <th scope="col">{{ __('វគ្គសិក្សា') }}</th>
                        <th scope="col">{{ __('ឆ្នាំ / ឆមាស') }}</th>
                        <th scope="col">{{ __('ថ្ងៃចុះឈ្មោះ') }}</th>
                        <th scope="col">{{ __('ស្ថានភាព') }}</th>
                        @perm('enrollments.delete')<th scope="col" class="text-right">{{ __('សកម្មភាព') }}</th>@endperm
                    </tr>
                </thead>
                <tbody>
                    @forelse ($enrollments as $enrollment)
                        <tr>
                            <td>{{ $enrollments->firstItem() + $loop->index }}</td>
                            <td>
                                @if ($enrollment->student)<span class="lms-code">{{ $enrollment->student->student_code }}</span>@else — @endif
                            </td>
                            <td>
                                @if ($enrollment->student)
                                    <div class="lms-person">
                                        <span class="lms-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($enrollment->student->khmer_name ?: $enrollment->student->latin_name ?: '?', 0, 1)) }}</span>
                                        <div>
                                            <div class="kh">{{ $enrollment->student->khmer_name ?: '—' }}</div>
                                            <div class="latin">{{ $enrollment->student->latin_name ?: '—' }}</div>
                                        </div>
                                    </div>
                                @else — @endif
                            </td>
                            <td class="enr-course">
                                {{ $enrollment->course?->course_name ?? '—' }}
                                <div class="enr-sub">{{ $enrollment->course?->course_code }}</div>
                            </td>
                            <td>
                                @if ($enrollment->academicYear && $enrollment->semester)
                                    {{ $enrollment->academicYear->year_name }}
                                    <div class="enr-sub">{{ $enrollment->semester->semester_name }}</div>
                                @else
                                    <span class="enr-status review">{{ __('ត្រូវពិនិត្យ') }}</span>
                                @endif
                            </td>
                            <td>{{ $enrollment->enrollment_date ? \Illuminate\Support\Carbon::parse($enrollment->enrollment_date)->format('Y-m-d') : '—' }}</td>
                            <td>
                                @if ($enrollment->isFinalized())
                                    <span class="enr-status completed" title="{{ __('លទ្ធផលផ្លូវការ') }}">{{ $statusLabels[$enrollment->status] ?? $enrollment->status }} · {{ $enrollment->final_letter }}</span>
                                @else
                                    @perm('enrollments.update')
                                    <form action="{{ route('enrollments.update', $enrollment) }}" method="POST" class="d-inline">
                                        @csrf @method('PUT')
                                        <select name="status" class="form-control form-control-sm enr-status {{ $enrollment->status }}" onchange="this.form.submit()" aria-label="{{ __('ស្ថានភាព') }} {{ $enrollment->student?->student_code }}">
                                            @foreach ($statusLabels as $st => $label)<option value="{{ $st }}" @selected($enrollment->status === $st)>{{ $label }}</option>@endforeach
                                        </select>
                                    </form>
                                    @else
                                    <span class="enr-status {{ $enrollment->status }}">{{ $statusLabels[$enrollment->status] ?? $enrollment->status }}</span>
                                    @endperm
                                @endif
                            </td>
                            @perm('enrollments.delete')
                            <td class="text-right">
                                <form action="{{ route('enrollments.destroy', $enrollment) }}" method="POST" class="d-inline" onsubmit="return confirm(@js(__('តើអ្នកពិតជាចង់លុបមែនទេ? (ការចុះឈ្មោះដែលមានប្រវត្តិសិក្សា មិនអាចលុបបានទេ)')));">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-lms-soft enr-delete text-danger" title="{{ __('លុប') }}" aria-label="{{ __('លុបការចុះឈ្មោះ') }} {{ $enrollment->student?->student_code }}">
                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </td>
                            @endperm
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="lms-empty"><i class="fas fa-inbox" aria-hidden="true"></i> {{ __('រកមិនឃើញការចុះឈ្មោះ។') }}</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="enr-footer">
            <span class="enr-sub">{{ __('បង្ហាញ') }} {{ $enrollments->firstItem() ?? 0 }}–{{ $enrollments->lastItem() ?? 0 }} {{ __('នៃ') }} {{ $enrollments->total() }}</span>
            {{ $enrollments->onEachSide(1)->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>

@perm('enrollments.create')
@push('modals')
<div class="modal fade" id="createModal" tabindex="-1" role="dialog" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form action="{{ route('enrollments.store') }}" method="POST">
            @csrf
            <input type="hidden" name="_enrollment_form" value="1">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createModalLabel">{{ __('ការចុះឈ្មោះថ្មី') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    
                    @if ($errors->any() && old('_enrollment_form'))
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="form-group">
                        <label for="course_id">{{ __('វគ្គសិក្សា') }} <span class="text-danger">*</span></label>
                        <select name="course_id" id="course_id" class="form-control select2" style="width: 100%;" required>
                            <option value="">-- {{ __('ជ្រើសរើសវគ្គសិក្សា') }} --</option>
                            @foreach($courses as $course)
                                <option value="{{ $course->course_id }}" {{ old('course_id') == $course->course_id ? 'selected' : '' }}>
                                    {{ $course->course_name }} ({{ $course->course_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="student_id">{{ __('និស្សិត') }} <span class="text-danger">*</span></label>
                        <select name="student_id" id="student_id" class="form-control select2" style="width: 100%;" required>
                            <option value="">-- {{ __('ជ្រើសរើសនិស្សិត') }} --</option>
                            @foreach($students as $student)
                                <option value="{{ $student->student_id }}" {{ old('student_id') == $student->student_id ? 'selected' : '' }}>
                                    {{ $student->first_name }} {{ $student->last_name }} ({{ $student->student_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="enr-date">{{ __('កាលបរិច្ឆេទចុះឈ្មោះ') }} <span class="text-danger">*</span></label>
                        <input type="date" name="enrollment_date" id="enr-date" class="form-control" value="{{ old('enrollment_date', date('Y-m-d')) }}" required>
                    </div>

                    <div class="form-group">
                        <label for="enr-state">{{ __('ស្ថានភាព') }} <span class="text-danger">*</span></label>
                        <select name="status" id="enr-state" class="form-control" required>
                            <option value="studying" {{ old('status') == 'studying' ? 'selected' : '' }}>{{ __('កំពុងសិក្សា') }}</option>
                            <option value="completed" {{ old('status') == 'completed' ? 'selected' : '' }}>{{ __('បញ្ចប់') }}</option>
                            <option value="dropped" {{ old('status') == 'dropped' ? 'selected' : '' }}>{{ __('បោះបង់') }}</option>
                        </select>
                    </div>

                    <div class="form-group enr-note">
                        <label for="enr-note">{{ __('កំណត់សម្គាល់') }}</label>
                        <textarea name="note" id="enr-note" maxlength="1000" class="form-control" rows="3">{{ old('note') }}</textarea>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-lms-soft" data-dismiss="modal">{{ __('បោះបង់') }}</button>
                    <button type="submit" class="btn-lms"><i class="fas fa-plus" aria-hidden="true"></i> {{ __('ចុះឈ្មោះ') }}</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="classModal" tabindex="-1" role="dialog" aria-labelledby="classModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form action="{{ route('enrollments.class') }}" method="POST">
            @csrf
            <input type="hidden" name="_class_form" value="1">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="classModalLabel">{{ __('ចុះឈ្មោះតាមដេប៉ាតឺម៉ង់ និងឆ្នាំសិក្សា') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    @if ($errors->any() && old('_class_form'))
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="form-group">
                        <label for="class-department">{{ __('ដេប៉ាតឺម៉ង់') }} <span class="text-danger">*</span></label>
                        <select name="department_id" id="class-department" class="form-control" required>
                            <option value="">-- {{ __('ជ្រើសរើសដេប៉ាតឺម៉ង់') }} --</option>
                            @foreach ($departments as $d)<option value="{{ $d->department_id }}" @selected(old('department_id') == $d->department_id)>{{ $d->department_name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="class-year">{{ __('ឆ្នាំសិក្សា') }} <span class="text-danger">*</span></label>
                        <select name="year_level" id="class-year" class="form-control" required>
                            <option value="">-- {{ __('ជ្រើសរើសឆ្នាំ') }} --</option>
                            @foreach (range(1, 5) as $y)<option value="{{ $y }}" @selected(old('year_level') == $y)>{{ __('ឆ្នាំទី') }} {{ $y }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="class-course">{{ __('វគ្គសិក្សា') }} <span class="text-danger">*</span></label>
                        <select name="course_id" id="class-course" class="form-control" required>
                            <option value="">-- {{ __('ជ្រើសរើសវគ្គសិក្សា') }} --</option>
                            @foreach ($courses as $c)<option value="{{ $c->course_id }}" @selected(old('_class_form') && old('course_id') == $c->course_id)>{{ $c->course_name }} ({{ $c->course_code }})</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="class-date">{{ __('កាលបរិច្ឆេទចុះឈ្មោះ') }} <span class="text-danger">*</span></label>
                        <input type="date" name="enrollment_date" id="class-date" class="form-control" value="{{ old('enrollment_date', date('Y-m-d')) }}" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-lms-soft" data-dismiss="modal">{{ __('បោះបង់') }}</button>
                    <button type="submit" class="btn-lms"><i class="fas fa-users" aria-hidden="true"></i> {{ __('ចុះឈ្មោះទាំងក្រុម') }}</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endpush
@push('scripts')
    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('#createModal .select2').select2({
                theme: 'bootstrap4',
                width: '100%',
                dropdownParent: $('#createModal') // Fix for Select2 search input focus in Bootstrap modals
            });

            @if ($errors->any() && old('_enrollment_form'))
                $('#createModal').modal('show');
            @elseif ($errors->any() && old('_class_form'))
                $('#classModal').modal('show');
            @endif

            const enrolledStudentsMap = @json($enrolledStudentsMap);

            $('#course_id').on('change', function() {
                const courseId = $(this).val();
                const enrolledStudentIds = enrolledStudentsMap[courseId] || [];

                $('#student_id option').each(function() {
                    const studentId = $(this).val();
                    if (studentId === "") return;

                    if (enrolledStudentIds.includes(parseInt(studentId))) {
                        $(this).prop('disabled', true);
                        if ($(this).is(':selected')) {
                            $('#student_id').val(null).trigger('change');
                        }
                    } else {
                        $(this).prop('disabled', false);
                    }
                });

                // Tell Select2 to update the dropdown based on new disabled properties
                $('#student_id').select2('destroy').select2({
                    theme: 'bootstrap4',
                    width: '100%',
                    dropdownParent: $('#createModal')
                });
            });

            // Trigger change on load if a course is already selected (e.g. from old input)
            if ($('#course_id').val()) {
                $('#course_id').trigger('change');
            }
        });
    </script>
@endpush
@endperm
@endsection
