@extends('layouts.master')

@section('title', __('ឆមាស | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .semester-list .phase, .semester-list .active-flag { display: inline-block; padding: .2rem .65rem; border-radius: 1rem; font-size: .85rem; font-weight: 600; }
        .semester-list .phase.current { background: #dcfce7; color: #156641; }
        .semester-list .phase.upcoming { background: #e0f2fe; color: #0369a1; }
        .semester-list .phase.finished { background: #edf1f5; color: #526173; }
        .semester-list .active-flag { background: #fef3c7; color: #92400e; }
        .semester-list .sem-actions { display: inline-flex; flex-wrap: nowrap; gap: .4rem; }
        .semester-list .sem-actions form { margin: 0; }
        .semester-list .sem-actions .btn-lms-soft { width: 38px; padding: 0; justify-content: center; }
        .semester-list .sem-actions .btn-lms-soft:disabled { opacity: .5; cursor: not-allowed; }
        .semester-list .table :is(th,td) { vertical-align: middle; white-space: nowrap; }
        .semester-list .dataTables_wrapper > .row:nth-child(2) > div { overflow-x: auto; }
        .semester-list .lms-filter { margin-bottom: 1rem; }
        .semester-list .sem-missing { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
    </style>
@endpush

@php
    $canManage = auth()->user()->hasPermission('academics.manage');
@endphp

@section('content')
<div class="lms-page semester-list">
    @include('partials.lms.head', ['icon' => 'fa-columns', 'title' => __('ឆមាស'), 'subtitle' => __('គ្រប់គ្រងឆមាសក្នុងឆ្នាំសិក្សានីមួយៗ (Semesters)'),
        'crumbs' => [__('ឆ្នាំសិក្សា') => route('academic-years.index'), __('ឆមាស') => null]])

    <div class="lms-stats">
        <div class="lms-stat ok"><span class="ico"><i class="fas fa-play" aria-hidden="true"></i></span><div class="label">{{ __('ឆមាសបច្ចុប្បន្ន (តាមកាលបរិច្ឆេទ)') }}</div><div class="value" style="font-size:1.05rem">{{ $current?->label ?? '—' }}</div></div>
        <div class="lms-stat info"><span class="ico"><i class="fas fa-columns" aria-hidden="true"></i></span><div class="label">{{ __('ឆមាសទាំងអស់') }}</div><div class="value">{{ $semesters->count() }}</div></div>
        <div class="lms-stat {{ $yearsWithout->isNotEmpty() ? 'warn' : 'ok' }}"><span class="ico"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i></span><div class="label">{{ __('ឆ្នាំសិក្សាគ្មានឆមាស') }}</div><div class="value">{{ $yearsWithout->count() }}</div></div>
    </div>

    @if ($yearsWithout->isNotEmpty())
        <div class="lms-readonly sem-missing mb-3">
            <i class="fas fa-info-circle" aria-hidden="true"></i>
            <span>{{ __('ឆ្នាំសិក្សាមិនទាន់មានឆមាស (មិនអាចភ្ជាប់ការចុះឈ្មោះបាន)៖') }}</span>
            @foreach ($yearsWithout as $y)
                @if ($canManage)
                    <button type="button" class="btn-lms-soft" data-toggle="modal" data-target="#semModal" data-mode="create" data-year="{{ $y->academic_year_id }}" aria-label="{{ __('បន្ថែមឆមាសក្នុង') }} {{ $y->year_name }}"><i class="fas fa-plus" aria-hidden="true"></i> {{ $y->year_name }}</button>
                @else
                    <b>{{ $y->year_name }}</b>
                @endif
            @endforeach
        </div>
    @endif

    <form method="GET" class="lms-card lms-filter">
        <div class="field grow">
            <label for="academic_year_id">{{ __('ឆ្នាំសិក្សា') }}</label>
            <select name="academic_year_id" id="academic_year_id" class="form-control" onchange="this.form.submit()">
                <option value="">{{ __('ទាំងអស់') }}</option>
                @foreach ($years as $y)
                    <option value="{{ $y->academic_year_id }}" @selected($yearId == $y->academic_year_id)>{{ $y->year_name }}{{ $y->is_active ? ' ★' : '' }}</option>
                @endforeach
            </select>
        </div>
        @if ($canManage)
            <button type="button" class="btn-lms" data-toggle="modal" data-target="#semModal" data-mode="create" data-year="{{ $yearId }}"><i class="fas fa-plus" aria-hidden="true"></i> {{ __('បង្កើតឆមាស') }}</button>
        @endif
    </form>

    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="semesters-title"><i class="fas fa-columns text-primary" aria-hidden="true"></i> {{ __('បញ្ជីឆមាស') }}</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable w-100 mb-0" aria-labelledby="semesters-title">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ល.រ') }}</th>
                        <th scope="col">{{ __('ឆមាស') }}</th>
                        <th scope="col">{{ __('ឆ្នាំសិក្សា') }}</th>
                        <th scope="col">{{ __('ថ្ងៃចាប់ផ្តើម') }}</th>
                        <th scope="col">{{ __('ថ្ងៃបញ្ចប់') }}</th>
                        <th scope="col">{{ __('ស្ថានភាព') }}</th>
                        <th scope="col">{{ __('ការចុះឈ្មោះ') }}</th>
                        <th scope="col">{{ __('ព្រឹត្តិការណ៍') }}</th>
                        <th scope="col" class="text-right" data-orderable="false" data-searchable="false">{{ __('សកម្មភាព') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($semesters as $s)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><b>{{ $s->semester_name }}</b> @if ($s->is_active)<span class="active-flag">{{ __('សកម្ម') }}</span>@endif</td>
                            <td>{{ $s->academicYear?->year_name ?? '—' }}</td>
                            <td>{{ $s->start_date->format('Y-m-d') }}</td>
                            <td>{{ $s->end_date->format('Y-m-d') }}</td>
                            <td><span class="phase {{ $s->phase }}">{{ ['current' => __('កំពុងដំណើរការ'), 'upcoming' => __('នឹងមកដល់'), 'finished' => __('បានបញ្ចប់')][$s->phase] }}</span></td>
                            <td>{{ $s->enrollments_count }}</td>
                            <td><a href="{{ route('calendar.index', ['semester_id' => $s->semester_id]) }}">{{ $s->events_count }}</a></td>
                            <td class="text-right">
                                <div class="sem-actions">
                                    <a href="{{ route('calendar.index', ['semester_id' => $s->semester_id, 'date' => $s->start_date->toDateString()]) }}" class="btn-lms-soft" title="{{ __('មើលក្នុងប្រតិទិន') }}" aria-label="{{ __('មើល') }} {{ $s->label }} {{ __('ក្នុងប្រតិទិន') }}"><i class="fas fa-calendar-alt" aria-hidden="true"></i></a>
                                    @if ($canManage)
                                        @unless ($s->is_active)
                                            <form method="POST" action="{{ route('semesters.activate', $s) }}">@csrf
                                                <button type="submit" class="btn-lms-soft" title="{{ __('កំណត់ជាឆមាសសកម្ម') }}" aria-label="{{ __('កំណត់') }} {{ $s->label }} {{ __('ជាឆមាសសកម្ម') }}"><i class="fas fa-star text-warning" aria-hidden="true"></i></button>
                                            </form>
                                        @endunless
                                        <button type="button" class="btn-lms-soft" title="{{ __('កែប្រែ') }}" aria-label="{{ __('កែប្រែ') }} {{ $s->label }}" data-toggle="modal" data-target="#semModal" data-mode="edit"
                                            data-action="{{ route('semesters.update', $s) }}" data-year="{{ $s->academic_year_id }}" data-name="{{ $s->semester_name }}"
                                            data-start="{{ $s->start_date->toDateString() }}" data-end="{{ $s->end_date->toDateString() }}"><i class="fas fa-edit" aria-hidden="true"></i></button>
                                        @if ($s->enrollments_count === 0 && $s->events_count === 0)
                                            <form method="POST" action="{{ route('semesters.destroy', $s) }}" onsubmit="return confirm(@js(__('តើអ្នកពិតជាចង់លុបឆមាសនេះមែនទេ?')));">@csrf @method('DELETE')
                                                <button type="submit" class="btn-lms-soft text-danger" title="{{ __('លុប') }}" aria-label="{{ __('លុប') }} {{ $s->label }}"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                            </form>
                                        @else
                                            <button type="button" class="btn-lms-soft" disabled title="{{ __('មានទិន្នន័យសិក្សា — មិនអាចលុបបានទេ') }}" aria-label="{{ __('មិនអាចលុប') }} {{ $s->label }}"><i class="fas fa-lock" aria-hidden="true"></i></button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@if ($canManage)
<div class="modal fade" id="semModal" tabindex="-1" role="dialog" aria-labelledby="semModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('semesters.store') }}" class="modal-content" style="border-radius:16px" id="semForm">
            @csrf
            <input type="hidden" name="_method" value="POST" id="semMethod">
            <div class="modal-header">
                <h5 class="modal-title" id="semModalTitle">{{ __('បង្កើតឆមាស') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                @if ($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
                <div class="form-group">
                    <label for="sem_year">{{ __('ឆ្នាំសិក្សា') }} <span class="text-danger">*</span></label>
                    <select name="academic_year_id" id="sem_year" class="form-control" required>
                        @foreach ($years as $y)
                            <option value="{{ $y->academic_year_id }}" @selected(old('academic_year_id', $yearId) == $y->academic_year_id)>{{ $y->year_name }} ({{ $y->start_date }} — {{ $y->end_date }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="sem_name">{{ __('ឈ្មោះឆមាស') }} <span class="text-danger">*</span></label>
                    <input type="text" name="semester_name" id="sem_name" class="form-control" value="{{ old('semester_name') }}" required maxlength="100" placeholder="Semester 1">
                </div>
                <div class="form-row">
                    <div class="form-group col-6"><label for="sem_start">{{ __('ថ្ងៃចាប់ផ្ដើម') }} <span class="text-danger">*</span></label><input type="date" name="start_date" id="sem_start" class="form-control" value="{{ old('start_date') }}" required></div>
                    <div class="form-group col-6"><label for="sem_end">{{ __('ថ្ងៃបញ្ចប់') }} <span class="text-danger">*</span></label><input type="date" name="end_date" id="sem_end" class="form-control" value="{{ old('end_date') }}" required></div>
                </div>
                <small class="lms-muted">{{ __('ឆមាសត្រូវស្ថិតក្នុងឆ្នាំសិក្សា ហើយមិនត្រូវជាន់គ្នាទេ។') }}</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-lms-soft" data-dismiss="modal">{{ __('បោះបង់') }}</button>
                <button type="submit" class="btn-lms"><i class="fas fa-save" aria-hidden="true"></i> {{ __('រក្សាទុក') }}</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
$(function () {
    const form = $('#semForm');
    $('#semModal').on('show.bs.modal', function (e) {
        const b = $(e.relatedTarget);
        if (!b.length) return; // re-opened after a validation error: keep old input
        const edit = b.data('mode') === 'edit';
        $('#semModalTitle').text(edit ? @js(__('កែប្រែឆមាស')) : @js(__('បង្កើតឆមាស')));
        form.attr('action', edit ? b.data('action') : @json(route('semesters.store')));
        $('#semMethod').val(edit ? 'PUT' : 'POST');
        if (b.data('year')) $('#sem_year').val(b.data('year'));
        $('#sem_name').val(edit ? b.data('name') : '');
        $('#sem_start').val(edit ? b.data('start') : '');
        $('#sem_end').val(edit ? b.data('end') : '');
    });
    @if ($errors->any() && old('semester_name') !== null && old('_method', 'POST') === 'POST')
        $('#semModal').modal('show');
    @endif
});
</script>
@endpush
