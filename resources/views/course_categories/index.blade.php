@extends('layouts.master')

@section('title', __('ប្រភេទវគ្គសិក្សា | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<style>
    .category-list .category-actions { display: inline-flex; gap: .4rem; }
    .category-list .category-actions .btn-lms-soft { width: 38px; padding: 0; justify-content: center; }
    .category-list .table :is(th,td) { vertical-align: middle; }
    .category-list .table :is(th,td):not(:nth-child(3), :nth-child(4)) { white-space: nowrap; }
    .category-list .table td:nth-child(3) { min-width: 10rem; }
    .category-list .table td:nth-child(4) { min-width: 14rem; }
    .category-list .dataTables_wrapper > .row:nth-child(2) > div { overflow-x: auto; }
</style>
@endpush

@section('content')
<div class="lms-page category-list">
    @include('partials.lms.head', [
        'icon' => 'fa-tags',
        'title' => __('ប្រភេទវគ្គសិក្សា'),
        'subtitle' => __('គ្រប់គ្រងប្រភេទសម្រាប់រៀបចំវគ្គសិក្សា (Course Categories)'),
    ])
    {{-- Set when a category still has courses and cannot be deleted. --}}
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
    @endif
    <div class="lms-stats">
        <div class="lms-stat info">
            <span class="ico"><i class="fas fa-tags" aria-hidden="true"></i></span>
            <div class="label">{{ __('ប្រភេទទាំងអស់') }}</div><div class="value">{{ $courseCategories->count() }}</div>
        </div>
        <div class="lms-stat ok">
            <span class="ico"><i class="fas fa-layer-group" aria-hidden="true"></i></span>
            <div class="label">{{ __('វគ្គសិក្សាសរុប') }}</div><div class="value">{{ $courseCategories->sum('courses_count') }}</div>
        </div>
        <div class="lms-stat warn">
            <span class="ico"><i class="fas fa-exclamation-circle" aria-hidden="true"></i></span>
            <div class="label">{{ __('មិនទាន់មានវគ្គសិក្សា') }}</div><div class="value">{{ $courseCategories->where('courses_count', 0)->count() }}</div>
        </div>
    </div>
    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="categories-title"><i class="fas fa-tags text-primary" aria-hidden="true"></i> {{ __('បញ្ជីប្រភេទវគ្គសិក្សា') }}</h3>
            @perm('categories.create')
                <a href="{{ route('course-categories.create') }}" class="btn-lms">
                    <i class="fas fa-plus" aria-hidden="true"></i> {{ __('បង្កើតប្រភេទ') }}
                </a>
            @endperm
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable w-100 mb-0" aria-labelledby="categories-title">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ល.រ') }}</th>
                        <th scope="col">{{ __('កូដ') }}</th>
                        <th scope="col">{{ __('ប្រភេទ') }}</th>
                        <th scope="col">{{ __('ការពិពណ៌នា') }}</th>
                        <th scope="col">{{ __('ចំនួនវគ្គ') }}</th>
                        <th scope="col">{{ __('ថ្ងៃបង្កើត') }}</th>
                        {{-- The layout hides this column when the user has no action to use. --}}
                        <th scope="col" class="text-right" data-orderable="false" data-searchable="false">{{ __('សកម្មភាព') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($courseCategories as $category)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><span class="lms-code">{{ $category->category_code }}</span></td>
                            <td class="font-weight-bold">{{ $category->category_name }}</td>
                            <td>{{ $category->description ?: '—' }}</td>
                            <td>{{ $category->courses_count }}</td>
                            <td>{{ $category->created_at?->format('Y-m-d') }}</td>
                            <td class="text-right">
                                <div class="category-actions">
                                    @perm('categories.update')
                                    <a href="{{ route('course-categories.edit', $category) }}" class="btn-lms-soft" title="{{ __('កែប្រែ') }}" aria-label="{{ __('កែប្រែ') }} {{ $category->category_name }}">
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </a>
                                    @endperm
                                    @perm('categories.delete')
                                    <form action="{{ route('course-categories.destroy', $category) }}" method="POST" class="d-inline" onsubmit="return confirm(@js(__('តើអ្នកពិតជាចង់លុបប្រភេទវគ្គសិក្សានេះមែនទេ?')));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-lms-soft text-danger" title="{{ __('លុប') }}" aria-label="{{ __('លុប') }} {{ $category->category_name }}">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                    @endperm
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
