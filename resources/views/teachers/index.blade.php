@extends('layouts.master')

@section('title', __('គ្រូបង្រៀន | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<style>
    .teacher-list .teacher-actions { display: inline-flex; gap: .4rem; }
    .teacher-list .teacher-actions form { margin: 0; }
    .teacher-list .teacher-actions .btn-lms-soft { width: 38px; padding: 0; justify-content: center; }
    .teacher-list .teacher-status { display: inline-block; padding: .2rem .65rem; border-radius: 1rem; font-size: .85rem; font-weight: 600; background: #edf1f5; color: #526173; }
    .teacher-list .teacher-status.is-active { color: #156641; background: #dcfce7; }
    .teacher-list .table :is(th,td) { vertical-align: middle; white-space: nowrap; }
    .teacher-list .dataTables_wrapper > .row:nth-child(2) > div { overflow-x: auto; }
</style>
@endpush

@section('content')
<div class="lms-page teacher-list">
    @include('partials.lms.head', [
        'icon' => 'fa-chalkboard-teacher',
        'title' => __('គ្រូបង្រៀន'),
        'subtitle' => __('គ្រប់គ្រងបញ្ជីគ្រូបង្រៀន (Teachers)'),
    ])
    @php $activeCount = $teachers->where('status', 'active')->count(); @endphp
    <div class="lms-stats">
        <div class="lms-stat info">
            <span class="ico"><i class="fas fa-chalkboard-teacher" aria-hidden="true"></i></span>
            <div class="label">{{ __('គ្រូបង្រៀនទាំងអស់') }}</div><div class="value">{{ $teachers->count() }}</div>
        </div>
        <div class="lms-stat ok">
            <span class="ico"><i class="fas fa-check-circle" aria-hidden="true"></i></span>
            <div class="label">{{ __('សកម្ម') }}</div><div class="value">{{ $activeCount }}</div>
        </div>
        <div class="lms-stat warn">
            <span class="ico"><i class="fas fa-pause-circle" aria-hidden="true"></i></span>
            <div class="label">{{ __('ផ្អាក') }}</div><div class="value">{{ $teachers->count() - $activeCount }}</div>
        </div>
    </div>
    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="teachers-title"><i class="fas fa-chalkboard-teacher text-primary" aria-hidden="true"></i> {{ __('បញ្ជីគ្រូបង្រៀន') }}</h3>
            @perm('instructors.create')
                <a href="{{ route('teachers.create') }}" class="btn-lms">
                    <i class="fas fa-plus" aria-hidden="true"></i> {{ __('បង្កើតគ្រូបង្រៀន') }}
                </a>
            @endperm
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable w-100 mb-0" aria-labelledby="teachers-title">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ល.រ') }}</th>
                        <th scope="col">{{ __('កូដ') }}</th>
                        <th scope="col">{{ __('គ្រូបង្រៀន') }}</th>
                        <th scope="col">{{ __('ភេទ') }}</th>
                        <th scope="col">{{ __('លេខទូរស័ព្ទ') }}</th>
                        <th scope="col">{{ __('ស្ថានភាព') }}</th>
                        <th scope="col" class="text-right" data-orderable="false" data-searchable="false">{{ __('សកម្មភាព') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($teachers as $teacher)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><span class="lms-code">{{ $teacher->teacher_code }}</span></td>
                            <td>
                                <div class="lms-person">
                                    <span class="lms-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($teacher->khmer_name ?: $teacher->latin_name ?: '?', 0, 1)) }}</span>
                                    <div>
                                        <div class="kh">{{ $teacher->khmer_name ?: '—' }}</div>
                                        <div class="latin">{{ $teacher->latin_name ?: '—' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $teacher->gender ?: '—' }}</td>
                            <td>{{ $teacher->phone ?: '—' }}</td>
                            <td>
                                @if ($teacher->status == 'active')
                                    <span class="teacher-status is-active">{{ __('សកម្ម') }}</span>
                                @else
                                    <span class="teacher-status">{{ __('ផ្អាក') }}</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="teacher-actions">
                                    @perm('instructors.update')
                                    <a href="{{ route('teachers.edit', $teacher) }}" class="btn-lms-soft" title="{{ __('កែប្រែ') }}" aria-label="{{ __('កែប្រែ') }} {{ $teacher->teacher_code }}">
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </a>
                                    @endperm
                                    @perm('instructors.delete')
                                    <form action="{{ route('teachers.destroy', $teacher) }}" method="POST" onsubmit="return confirm(@js(__('តើអ្នកពិតជាចង់លុបមែនទេ?')));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-lms-soft text-danger" title="{{ __('លុប') }}" aria-label="{{ __('លុប') }} {{ $teacher->teacher_code }}">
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
