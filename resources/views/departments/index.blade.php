@extends('layouts.master')

@section('title', __('ដេប៉ាតឺម៉ង់ | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<style>
    .department-list .department-actions { display: inline-flex; gap: .4rem; }
    .department-list .department-actions .btn-lms-soft { width: 38px; padding: 0; justify-content: center; }
    .department-list .table :is(th,td) { vertical-align: middle; }
    .department-list .table :is(th,td):not(:nth-child(3), :nth-child(4)) { white-space: nowrap; }
    .department-list .table td:is(:nth-child(3), :nth-child(4)) { min-width: 12rem; }
    .department-list .dataTables_wrapper > .row:nth-child(2) > div { overflow-x: auto; }
</style>
@endpush

@section('content')
<div class="lms-page department-list">
    @include('partials.lms.head', [
        'icon' => 'fa-building',
        'title' => __('ដេប៉ាតឺម៉ង់'),
        'subtitle' => __('គ្រប់គ្រងបញ្ជីដេប៉ាតឺម៉ង់តាមមហាវិទ្យាល័យ (Departments)'),
    ])
    @php $withDean = $departments->filter(fn ($d) => filled($d->deans))->count(); @endphp
    <div class="lms-stats">
        <div class="lms-stat info">
            <span class="ico"><i class="fas fa-building" aria-hidden="true"></i></span>
            <div class="label">{{ __('ដេប៉ាតឺម៉ង់ទាំងអស់') }}</div><div class="value">{{ $departments->count() }}</div>
        </div>
        <div class="lms-stat ok">
            <span class="ico"><i class="fas fa-user-tie" aria-hidden="true"></i></span>
            <div class="label">{{ __('មានប្រធាន') }}</div><div class="value">{{ $withDean }}</div>
        </div>
        <div class="lms-stat warn">
            <span class="ico"><i class="fas fa-exclamation-circle" aria-hidden="true"></i></span>
            <div class="label">{{ __('មិនទាន់មានប្រធាន') }}</div><div class="value">{{ $departments->count() - $withDean }}</div>
        </div>
    </div>
    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="departments-title"><i class="fas fa-building text-primary" aria-hidden="true"></i> {{ __('បញ្ជីដេប៉ាតឺម៉ង់') }}</h3>
            @perm('academics.manage')
                <a href="{{ route('departments.create') }}" class="btn-lms">
                    <i class="fas fa-plus" aria-hidden="true"></i> {{ __('បង្កើតដេប៉ាតឺម៉ង់') }}
                </a>
            @endperm
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable w-100 mb-0" aria-labelledby="departments-title">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ល.រ') }}</th>
                        <th scope="col">{{ __('កូដ') }}</th>
                        <th scope="col">{{ __('ដេប៉ាតឺម៉ង់') }}</th>
                        <th scope="col">{{ __('មហាវិទ្យាល័យ') }}</th>
                        <th scope="col">{{ __('ប្រធាន') }}</th>
                        <th scope="col">{{ __('ថ្ងៃបង្កើត') }}</th>
                        @perm('academics.manage')
                            <th scope="col" class="text-right" data-orderable="false" data-searchable="false">{{ __('សកម្មភាព') }}</th>
                        @endperm
                    </tr>
                </thead>
                <tbody>
                    @foreach ($departments as $department)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><span class="lms-code">{{ $department->department_code }}</span></td>
                            <td class="font-weight-bold">{{ $department->department_name }}</td>
                            <td>{{ $department->faculty?->faculty_name ?? '—' }}</td>
                            <td>{{ $department->deans ?: '—' }}</td>
                            <td>{{ $department->created_at?->format('Y-m-d') }}</td>
                            @perm('academics.manage')
                            <td class="text-right">
                                <div class="department-actions">
                                    <a href="{{ route('departments.edit', $department) }}" class="btn-lms-soft" title="{{ __('កែប្រែ') }}" aria-label="{{ __('កែប្រែ') }} {{ $department->department_name }}">
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </a>
                                    <form action="{{ route('departments.destroy', $department) }}" method="POST" class="d-inline" onsubmit="return confirm(@js(__('តើអ្នកពិតជាចង់លុបដេប៉ាតឺម៉ង់នេះមែនទេ?')));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-lms-soft text-danger" title="{{ __('លុប') }}" aria-label="{{ __('លុប') }} {{ $department->department_name }}">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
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
