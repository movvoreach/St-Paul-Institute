@extends('layouts.master')

@section('title', __('ឆ្នាំសិក្សា | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<style>
    .year-list .year-actions .btn-lms-soft { width: 38px; padding: 0; justify-content: center; }
    .year-list .year-actions { display: inline-flex; gap: .4rem; }
    .year-list .year-actions .btn-lms-soft:disabled { opacity: .5; cursor: not-allowed; }
    .year-list .year-status { display: inline-block; padding: .2rem .65rem; border-radius: 1rem; font-size: .85rem; font-weight: 600; background: #edf1f5; color: #526173; }
    .year-list .year-status.is-active { color: #156641; background: #dcfce7; }
    .year-list .table :is(th,td) { vertical-align: middle; white-space: nowrap; }
    .year-list .dataTables_wrapper > .row:nth-child(2) > div { overflow-x: auto; }
    .year-list .lms-filter { margin-bottom: 1rem; }
</style>
@endpush

@section('content')
<div class="lms-page year-list">
    @include('partials.lms.head', [
        'icon' => 'fa-calendar-alt',
        'title' => __('ឆ្នាំសិក្សា'),
        'subtitle' => __('គ្រប់គ្រងកាលបរិច្ឆេទ និងស្ថានភាពឆ្នាំសិក្សា (Academic Years)'),
    ])
    @php
        $activeCount = $academicYears->where('is_active', true)->count();
        $total = $academicYears->count();
    @endphp
    <div class="lms-stats">
        <div class="lms-stat info">
            <span class="ico"><i class="fas fa-calendar-alt" aria-hidden="true"></i></span>
            <div class="label">{{ __('ឆ្នាំសិក្សាទាំងអស់') }}</div><div class="value">{{ $total }}</div>
        </div>
        <div class="lms-stat ok">
            <span class="ico"><i class="fas fa-check-circle" aria-hidden="true"></i></span>
            <div class="label">{{ __('ឆ្នាំសិក្សាសកម្ម') }}</div><div class="value">{{ $activeCount }}</div>
        </div>
        <div class="lms-stat warn">
            <span class="ico"><i class="fas fa-pause-circle" aria-hidden="true"></i></span>
            <div class="label">{{ __('ឆ្នាំសិក្សាអសកម្ម') }}</div><div class="value">{{ $total - $activeCount }}</div>
        </div>
    </div>
    <div class="lms-card lms-filter">
        <div class="field grow">
            <label for="yearStatus">{{ __('ស្ថានភាព') }}</label>
            <select id="yearStatus" class="form-control">
                <option value="">{{ __('ទាំងអស់') }}</option>
                <option value="{{ __('សកម្ម') }}">{{ __('សកម្ម') }}</option>
                <option value="{{ __('អសកម្ម') }}">{{ __('អសកម្ម') }}</option>
            </select>
        </div>
        @perm('academics.manage')
            <a href="{{ route('academic-years.create') }}" class="btn-lms" data-year-editor aria-haspopup="dialog">
                <i class="fas fa-plus" aria-hidden="true"></i> {{ __('បង្កើតឆ្នាំសិក្សា') }}
            </a>
        @endperm
    </div>
    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="years-title"><i class="fas fa-calendar-alt text-primary" aria-hidden="true"></i> {{ __('បញ្ជីឆ្នាំសិក្សា') }}</h3>
        </div>
        <div class="table-responsive">
            <table id="yearsTable" class="table table-hover datatable w-100 mb-0" aria-labelledby="years-title">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ល.រ') }}</th>
                        <th scope="col">{{ __('ឆ្នាំសិក្សា') }}</th>
                        <th scope="col">{{ __('ថ្ងៃចាប់ផ្តើម') }}</th>
                        <th scope="col">{{ __('ថ្ងៃបញ្ចប់') }}</th>
                        <th scope="col">{{ __('ស្ថានភាព') }}</th>
                        @perm('academics.manage')
                            <th scope="col" class="text-right" data-orderable="false" data-searchable="false">{{ __('សកម្មភាព') }}</th>
                        @endperm
                    </tr>
                </thead>
                <tbody>
                    @foreach ($academicYears as $academicYear)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="font-weight-bold">{{ $academicYear->year_name }}</td>
                            <td>{{ $academicYear->start_date }}</td>
                            <td>{{ $academicYear->end_date }}</td>
                            <td>
                                @if($academicYear->is_active)
                                    <span class="year-status is-active">{{ __('សកម្ម') }}</span>
                                @else
                                    <span class="year-status">{{ __('អសកម្ម') }}</span>
                                @endif
                            </td>
                            @perm('academics.manage')
                            <td class="text-right">
                                <div class="year-actions">
                                    <a href="{{ route('academic-years.edit', $academicYear) }}" class="btn-lms-soft" title="{{ __('កែប្រែ') }}" aria-label="{{ __('កែប្រែ') }} {{ $academicYear->year_name }}"
                                       aria-haspopup="dialog" data-year-editor="{{ $academicYear->getKey() }}"
                                       data-update="{{ route('academic-years.update', $academicYear) }}"
                                       data-name="{{ $academicYear->year_name }}" data-start="{{ $academicYear->start_date }}"
                                       data-end="{{ $academicYear->end_date }}" data-active="{{ (int) $academicYear->is_active }}">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @if ($academicYear->isInUse())
                                    <button type="button" class="btn-lms-soft" disabled title="{{ __('មានទិន្នន័យសិក្សា — មិនអាចលុបបានទេ') }}" aria-label="{{ __('មិនអាចលុប') }} {{ $academicYear->year_name }}">
                                        <i class="fas fa-lock" aria-hidden="true"></i>
                                    </button>
                                @else
                                    <form action="{{ route('academic-years.destroy', $academicYear) }}" method="POST" class="d-inline" onsubmit="return confirm(@js(__('តើអ្នកពិតជាចង់លុបមែនទេ?')));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-lms-soft text-danger" title="{{ __('លុប') }}" aria-label="{{ __('លុប') }} {{ $academicYear->year_name }}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                                </div>
                            </td>
                            @endperm
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@perm('academics.manage')
    @include('academic_years._editor')
@endperm

@push('scripts')
<script>
$(function () {
    $('#yearStatus').on('change', function () {
        const status = this.value;
        $('#yearsTable').DataTable().column(4).search(status ? '^' + status + '$' : '', true, false).draw();
    });
});
</script>
@endpush
