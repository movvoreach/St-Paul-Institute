@extends('layouts.master')

@section('title', __('មហាវិទ្យាល័យ | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<style>
    .faculty-list .faculty-actions { display: inline-flex; gap: .4rem; }
    .faculty-list .faculty-actions .btn-lms-soft { width: 38px; padding: 0; justify-content: center; }
    .faculty-list .table :is(th,td) { vertical-align: middle; }
    .faculty-list .table :is(th,td):not(:nth-child(3)) { white-space: nowrap; }
    .faculty-list .table td:nth-child(3) { min-width: 14rem; }
    .faculty-list .dataTables_wrapper > .row:nth-child(2) > div { overflow-x: auto; }
</style>
@endpush

@section('content')
<div class="lms-page faculty-list">
    @include('partials.lms.head', [
        'icon' => 'fa-university',
        'title' => __('មហាវិទ្យាល័យ'),
        'subtitle' => __('គ្រប់គ្រងបញ្ជីមហាវិទ្យាល័យ (Faculties)'),
    ])
    <div class="lms-stats">
        <div class="lms-stat info">
            <span class="ico"><i class="fas fa-university" aria-hidden="true"></i></span>
            <div class="label">{{ __('មហាវិទ្យាល័យទាំងអស់') }}</div><div class="value">{{ $faculties->count() }}</div>
        </div>
        <div class="lms-stat ok">
            <span class="ico"><i class="fas fa-building" aria-hidden="true"></i></span>
            <div class="label">{{ __('ដេប៉ាតឺម៉ង់សរុប') }}</div><div class="value">{{ $faculties->sum('departments_count') }}</div>
        </div>
        <div class="lms-stat warn">
            <span class="ico"><i class="fas fa-exclamation-circle" aria-hidden="true"></i></span>
            <div class="label">{{ __('មិនទាន់មានដេប៉ាតឺម៉ង់') }}</div><div class="value">{{ $faculties->where('departments_count', 0)->count() }}</div>
        </div>
    </div>
    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="faculties-title"><i class="fas fa-university text-primary" aria-hidden="true"></i> {{ __('បញ្ជីមហាវិទ្យាល័យ') }}</h3>
            @perm('academics.manage')
                <a href="{{ route('faculties.create') }}" class="btn-lms">
                    <i class="fas fa-plus" aria-hidden="true"></i> {{ __('បង្កើតមហាវិទ្យាល័យ') }}
                </a>
            @endperm
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable w-100 mb-0" aria-labelledby="faculties-title">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ល.រ') }}</th>
                        <th scope="col">{{ __('កូដ') }}</th>
                        <th scope="col">{{ __('មហាវិទ្យាល័យ') }}</th>
                        <th scope="col">{{ __('ដេប៉ាតឺម៉ង់') }}</th>
                        <th scope="col">{{ __('ថ្ងៃបង្កើត') }}</th>
                        @perm('academics.manage')
                            <th scope="col" class="text-right" data-orderable="false" data-searchable="false">{{ __('សកម្មភាព') }}</th>
                        @endperm
                    </tr>
                </thead>
                <tbody>
                    @foreach ($faculties as $faculty)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><span class="lms-code">{{ $faculty->faculty_code }}</span></td>
                            <td class="font-weight-bold">{{ $faculty->faculty_name }}</td>
                            <td>{{ $faculty->departments_count }}</td>
                            <td>{{ $faculty->created_at?->format('Y-m-d') }}</td>
                            @perm('academics.manage')
                            <td class="text-right">
                                <div class="faculty-actions">
                                    <a href="{{ route('faculties.edit', $faculty) }}" class="btn-lms-soft" title="{{ __('កែប្រែ') }}" aria-label="{{ __('កែប្រែ') }} {{ $faculty->faculty_name }}">
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </a>
                                    <form action="{{ route('faculties.destroy', $faculty) }}" method="POST" class="d-inline" onsubmit="return confirm(@js(__('តើអ្នកពិតជាចង់លុបមហាវិទ្យាល័យនេះមែនទេ?')));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-lms-soft text-danger" title="{{ __('លុប') }}" aria-label="{{ __('លុប') }} {{ $faculty->faculty_name }}">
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
