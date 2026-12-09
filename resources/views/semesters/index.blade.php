@extends('layouts.master')

@section('title', 'ឆមាស | LMS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .sem-year { margin-bottom: 18px; }
        .sem-year .lms-card-head h3 small { font-weight: 500; color: #64748b; margin-left: 6px; }
        .sem-track { position: relative; height: 10px; border-radius: 99px; background: #f1f5f9; margin: 4px 20px 16px; overflow: hidden; }
        .sem-track span { position: absolute; top: 0; bottom: 0; border-radius: 99px; background: #93c5fd; }
        .sem-track span.current { background: #0568a0; }
        .sem-track i { position: absolute; top: -3px; bottom: -3px; width: 2px; background: #dc2626; }
        .phase { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 99px; font-size: 12px; font-weight: 700; }
        .phase.current { background: #dcfce7; color: #15803d; }
        .phase.upcoming { background: #e0f2fe; color: #0369a1; }
        .phase.finished { background: #f1f5f9; color: #64748b; }
        .active-flag { display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 99px; font-size: 12px; font-weight: 700; background: #fef3c7; color: #b45309; }
        .sem-actions { display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap; }
        .sem-actions form { margin: 0; }
    </style>
@endpush

@php
    $byYear = $semesters->groupBy('academic_year_id');
    $shownYears = $yearId ? $years->where('academic_year_id', $yearId) : $years;
    $canManage = auth()->user()->hasPermission('academics.manage');
@endphp

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-columns', 'title' => 'ឆមាស', 'subtitle' => 'កំណត់ឆមាសក្នុងឆ្នាំសិក្សានីមួយៗ — ប្រើសម្រាប់ការចុះឈ្មោះ លទ្ធផល និងប្រតិទិន (Semesters)',
        'crumbs' => ['ឆ្នាំសិក្សា' => route('academic-years.index'), 'ឆមាស' => null]])

    @error('semester')<div class="alert alert-danger" style="border-radius:14px">{{ $message }}</div>@enderror

    <div class="lms-stats">
        <div class="lms-stat hero"><span class="ico"><i class="fas fa-play"></i></span><div class="label">ឆមាសបច្ចុប្បន្ន (តាមកាលបរិច្ឆេទ)</div><div class="value" style="font-size:1.05rem">{{ $current?->label ?? '—' }}</div></div>
        <div class="lms-stat info"><span class="ico"><i class="fas fa-columns"></i></span><div class="label">ឆមាសទាំងអស់</div><div class="value">{{ $semesters->count() }}</div></div>
        <div class="lms-stat {{ $yearsWithout->isNotEmpty() ? 'warn' : 'ok' }}"><span class="ico"><i class="fas fa-exclamation-triangle"></i></span><div class="label">ឆ្នាំសិក្សាគ្មានឆមាស</div><div class="value">{{ $yearsWithout->count() }}</div></div>
    </div>

    @if ($yearsWithout->isNotEmpty())
        <div class="alert alert-warning" style="border-radius:14px">
            <i class="fas fa-info-circle mr-1"></i>
            ឆ្នាំសិក្សា <b>{{ $yearsWithout->pluck('year_name')->join(', ') }}</b> មិនទាន់មានឆមាស។ ការចុះឈ្មោះក្នុងឆ្នាំនោះមិនអាចភ្ជាប់ទៅឆមាសបានទេ។
        </div>
    @endif

    <form method="GET" class="lms-card lms-filter">
        <div class="field grow">
            <label for="academic_year_id">ឆ្នាំសិក្សា</label>
            <select name="academic_year_id" id="academic_year_id" class="form-control" onchange="this.form.submit()">
                <option value="">ទាំងអស់</option>
                @foreach ($years as $y)
                    <option value="{{ $y->academic_year_id }}" @selected($yearId == $y->academic_year_id)>{{ $y->year_name }}{{ $y->is_active ? ' ★' : '' }}</option>
                @endforeach
            </select>
        </div>
        @if ($canManage)
            <button type="button" class="btn-lms" style="height:42px" data-toggle="modal" data-target="#semModal" data-mode="create"><i class="fas fa-plus" aria-hidden="true"></i> បង្កើតឆមាស</button>
        @endif
    </form>

    @forelse ($shownYears as $y)
        @php
            $list = ($byYear[$y->academic_year_id] ?? collect())->sortBy('start_date');
            $ys = $y->start_date ? \Illuminate\Support\Carbon::parse($y->start_date) : null;
            $ye = $y->end_date ? \Illuminate\Support\Carbon::parse($y->end_date) : null;
            $span = ($ys && $ye) ? max(1, $ys->diffInDays($ye)) : null;
        @endphp
        <div class="lms-card sem-year">
            <div class="lms-card-head">
                <h3><i class="fas fa-calendar text-primary mr-1" aria-hidden="true"></i> {{ $y->year_name }}
                    <small>{{ $ys?->format('d/m/Y') }} — {{ $ye?->format('d/m/Y') }}</small>
                    @if ($y->is_active)<span class="active-flag ml-1"><i class="fas fa-star"></i> ឆ្នាំសកម្ម</span>@endif
                </h3>
                @if ($canManage)
                    <button type="button" class="btn-lms-soft" data-toggle="modal" data-target="#semModal" data-mode="create" data-year="{{ $y->academic_year_id }}"><i class="fas fa-plus" aria-hidden="true"></i> បន្ថែម</button>
                @endif
            </div>
            @if ($span && $list->isNotEmpty())
                <div class="sem-track" aria-hidden="true">
                    @foreach ($list as $s)
                        <span class="{{ $s->phase === 'current' ? 'current' : '' }}" style="left: {{ max(0, $ys->diffInDays($s->start_date, false)) / $span * 100 }}%; width: {{ max(1, $s->start_date->diffInDays($s->end_date)) / $span * 100 }}%" title="{{ $s->semester_name }}"></span>
                    @endforeach
                    @if (today()->between($ys, $ye))<i style="left: {{ $ys->diffInDays(today()) / $span * 100 }}%"></i>@endif
                </div>
            @endif
            @if ($list->isEmpty())
                <div class="lms-empty"><i class="fas fa-columns" aria-hidden="true"></i> មិនទាន់មានឆមាសក្នុងឆ្នាំនេះទេ។</div>
            @else
                <div class="table-responsive">
                    <table class="lms-table">
                        <thead><tr><th>ឆមាស</th><th>កាលបរិច្ឆេទ</th><th>ស្ថានភាព</th><th class="text-center">ការចុះឈ្មោះ</th><th class="text-center">ព្រឹត្តិការណ៍</th><th class="text-right">សកម្មភាព</th></tr></thead>
                        <tbody>
                        @foreach ($list as $s)
                            <tr>
                                <td><b>{{ $s->semester_name }}</b> @if ($s->is_active)<span class="active-flag ml-1"><i class="fas fa-star"></i> សកម្ម</span>@endif</td>
                                <td>{{ $s->start_date->format('d/m/Y') }} — {{ $s->end_date->format('d/m/Y') }}<div class="lms-muted small">{{ $s->start_date->diffInWeeks($s->end_date) }} សប្ដាហ៍</div></td>
                                <td><span class="phase {{ $s->phase }}">{{ ['current' => 'កំពុងដំណើរការ', 'upcoming' => 'នឹងមកដល់', 'finished' => 'បានបញ្ចប់'][$s->phase] }}</span></td>
                                <td class="text-center">{{ $s->enrollments_count }}</td>
                                <td class="text-center"><a href="{{ route('calendar.index', ['semester_id' => $s->semester_id]) }}">{{ $s->events_count }}</a></td>
                                <td>
                                    <div class="sem-actions">
                                        <a href="{{ route('calendar.index', ['semester_id' => $s->semester_id, 'date' => $s->start_date->toDateString()]) }}" class="btn-lms-soft" title="មើលក្នុងប្រតិទិន"><i class="fas fa-calendar-alt" aria-hidden="true"></i></a>
                                        @if ($canManage)
                                            @unless ($s->is_active)
                                                <form method="POST" action="{{ route('semesters.activate', $s) }}">@csrf
                                                    <button class="btn-lms-soft" title="កំណត់ជាឆមាសសកម្ម"><i class="fas fa-star text-warning" aria-hidden="true"></i></button>
                                                </form>
                                            @endunless
                                            <button type="button" class="btn-lms-soft" title="កែប្រែ" data-toggle="modal" data-target="#semModal" data-mode="edit"
                                                data-action="{{ route('semesters.update', $s) }}" data-year="{{ $s->academic_year_id }}" data-name="{{ $s->semester_name }}"
                                                data-start="{{ $s->start_date->toDateString() }}" data-end="{{ $s->end_date->toDateString() }}"><i class="fas fa-edit" aria-hidden="true"></i></button>
                                            @if ($s->enrollments_count === 0 && $s->events_count === 0)
                                                <form method="POST" action="{{ route('semesters.destroy', $s) }}" onsubmit="return confirm('លុប {{ $s->semester_name }}?')">@csrf @method('DELETE')
                                                    <button class="btn-lms-soft text-danger" title="លុប"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                                </form>
                                            @else
                                                <button class="btn-lms-soft" disabled title="មានទិន្នន័យសិក្សា — មិនអាចលុបបានទេ"><i class="fas fa-lock" aria-hidden="true"></i></button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @empty
        <div class="lms-card"><div class="lms-empty"><i class="fas fa-calendar" aria-hidden="true"></i> មិនទាន់មានឆ្នាំសិក្សាទេ។ <a href="{{ route('academic-years.create') }}">បង្កើតឆ្នាំសិក្សា</a></div></div>
    @endforelse
</div>

@if ($canManage)
<div class="modal fade" id="semModal" tabindex="-1" role="dialog" aria-labelledby="semModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('semesters.store') }}" class="modal-content" style="border-radius:16px" id="semForm">
            @csrf
            <input type="hidden" name="_method" value="POST" id="semMethod">
            <div class="modal-header">
                <h5 class="modal-title" id="semModalTitle">បង្កើតឆមាស</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                @if ($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
                <div class="form-group">
                    <label for="sem_year">ឆ្នាំសិក្សា <span class="text-danger">*</span></label>
                    <select name="academic_year_id" id="sem_year" class="form-control" required>
                        @foreach ($years as $y)
                            <option value="{{ $y->academic_year_id }}" @selected(old('academic_year_id', $yearId) == $y->academic_year_id)>{{ $y->year_name }} ({{ $y->start_date }} — {{ $y->end_date }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="sem_name">ឈ្មោះឆមាស <span class="text-danger">*</span></label>
                    <input type="text" name="semester_name" id="sem_name" class="form-control" value="{{ old('semester_name') }}" required maxlength="100" placeholder="Semester 1">
                </div>
                <div class="form-row">
                    <div class="form-group col-6"><label for="sem_start">ថ្ងៃចាប់ផ្ដើម <span class="text-danger">*</span></label><input type="date" name="start_date" id="sem_start" class="form-control" value="{{ old('start_date') }}" required></div>
                    <div class="form-group col-6"><label for="sem_end">ថ្ងៃបញ្ចប់ <span class="text-danger">*</span></label><input type="date" name="end_date" id="sem_end" class="form-control" value="{{ old('end_date') }}" required></div>
                </div>
                <small class="lms-muted">ឆមាសត្រូវស្ថិតក្នុងឆ្នាំសិក្សា ហើយមិនត្រូវជាន់គ្នាទេ។</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-lms-soft" data-dismiss="modal">បោះបង់</button>
                <button type="submit" class="btn-lms"><i class="fas fa-save" aria-hidden="true"></i> រក្សាទុក</button>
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
        $('#semModalTitle').text(edit ? 'កែប្រែឆមាស' : 'បង្កើតឆមាស');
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
