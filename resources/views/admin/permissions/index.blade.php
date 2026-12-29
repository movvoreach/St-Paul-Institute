@extends('layouts.master')

@section('title', __('សិទ្ធិអនុញ្ញាត | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<style>
    .permissions-page .table :is(th,td) { padding: .8rem 1rem; vertical-align: middle; }
    .permissions-page .table th { font-size: .86rem; white-space: nowrap; }
    .permissions-page .dataTables_wrapper > .row:nth-child(2) > div { overflow-x: auto; }
    .permissions-page .permission-name { min-width: 12rem; overflow-wrap: anywhere; }
    .permissions-page .permission-description { min-width: 12rem; max-width: 32rem; overflow-wrap: anywhere; }
    .permissions-page code { color: #526173; font-size: .83rem; }
    .permissions-page .action-label {
        display: inline-block;
        border-radius: 1rem;
        padding: .25rem .7rem;
        color: #135baa;
        background: #eaf3ff;
        font-weight: 600;
        font-size: .84rem;
        white-space: nowrap;
    }
    .permissions-page .action-label.create { color: #156641; background: #dcfce7; }
    .permissions-page .action-label.delete { color: #ac2634; background: #fff0f1; }
    .permissions-page .action-label.update { color: #884700; background: #fff3cf; }
    .permissions-page .matrix-scroll { max-height: 60vh; overflow: auto; }
    .permissions-page .matrix { border-collapse: separate; border-spacing: 0; }
    .permissions-page .matrix thead th { position: sticky; top: 0; z-index: 2; min-width: 6rem; }
    .permissions-page .matrix tr > th:first-child {
        position: sticky; left: 0; z-index: 1; min-width: min(13rem, 43vw);
        white-space: normal; overflow-wrap: anywhere; border-right: 1px solid #dee2e6;
    }
    .permissions-page .matrix thead tr > th:first-child { z-index: 3; }
    .permissions-page .matrix tbody th { background: white; }
    .permissions-page .matrix tbody tr:hover > :is(td,th) { background: #edf5ff; }
    .permissions-page .matrix td:last-child { min-width: 12rem; }
    @media (max-width: 767.98px) {
        .permissions-page .lms-stats { grid-template-columns: repeat(3,minmax(0,1fr)); gap: .5rem; }
        .permissions-page .lms-stats .lms-stat { min-height: 0; padding: .75rem .5rem; }
        .permissions-page .lms-stat .ico { display: none; }
        .permissions-page .table :is(th,td) { padding: .65rem; }
    }
</style>
@endpush

@section('content')
@php
    $helper = \App\Helpers\PermissionHelper::class;
    $standard = ['view', 'create', 'update', 'delete', 'publish', 'export'];
    $actionOf = fn ($permission) => str($permission->slug)->after('.')->value();
    $items = $permissions->flatten(1);
    $stats = [
        [__('សិទ្ធិ'), $items->count(), 'info', 'fa-key'],
        [__('ម៉ូឌុល'), $permissions->count(), 'hero', 'fa-layer-group'],
        [__('សកម្មភាព'), $items->map($actionOf)->unique()->count(), 'ok', 'fa-tasks'],
    ];
@endphp
<div class="lms-page permissions-page">
    @include('partials.lms.head', [
        'icon' => 'fa-key', 'title' => __('សិទ្ធិអនុញ្ញាត'),
        'subtitle' => __('ពិនិត្យសិទ្ធិតាមម៉ូឌុល និងសកម្មភាព'),
    ])

    <div class="lms-stats">
        @foreach($stats as [$label, $count, $tone, $icon])
            <div class="lms-stat {{ $tone }}">
                <span class="ico"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>
                <div class="label">{{ $label }}</div>
                <div class="value">{{ number_format($count) }}</div>
            </div>
        @endforeach
    </div>

    <form class="lms-card lms-filter" method="GET" action="{{ route('admin.permissions.index') }}">
        <div class="field grow">
            <label for="permission-module">{{ __('ម៉ូឌុល') }}</label>
            <select class="form-control" id="permission-module" name="module">
                <option value="">{{ __('ទាំងអស់') }}</option>
                @foreach($modules as $module)
                    <option value="{{ $module }}" @selected($selectedModule === (string) $module)>{{ $helper::module($module) }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-lms" type="submit"><i class="fas fa-filter" aria-hidden="true"></i> {{ __('ចម្រាញ់') }}</button>
        @if($selectedModule !== '' || request()->filled('search'))
            <a href="{{ route('admin.permissions.index') }}" class="btn-lms-soft">{{ __('សម្អាត') }}</a>
        @endif
    </form>

    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="permission-title"><i class="fas fa-list text-primary" aria-hidden="true"></i> {{ __('បញ្ជីសិទ្ធិ') }}</h3>
        </div>
        <div class="table-responsive">
            <table id="permission-list" class="table table-hover datatable w-100 mb-0" aria-labelledby="permission-title">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ល.រ') }}</th>
                        <th scope="col" data-priority="3">{{ __('ម៉ូឌុល') }}</th>
                        <th scope="col" data-priority="1">{{ __('ឈ្មោះ និងកូដសិទ្ធិ') }}</th>
                        <th scope="col" data-priority="2">{{ __('សកម្មភាព') }}</th>
                        <th scope="col">{{ __('ការពិពណ៌នា') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $permission)
                        @php($action = $actionOf($permission))
                        <tr>
                            <td class="text-muted">{{ $loop->iteration }}</td>
                            <td>
                                {{ $helper::module($permission->module) }}
                                @if($helper::module($permission->module) !== $permission->module)
                                    <small class="d-block text-muted">{{ $permission->module }}</small>
                                @endif
                            </td>
                            <td class="permission-name">
                                <strong>{{ $permission->name }}</strong>
                                <code class="d-block">{{ $permission->slug }}</code>
                            </td>
                            <td><span class="action-label {{ $action }}">{{ $helper::action($action) }}</span></td>
                            <td class="permission-description">{{ $permission->description ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($permissions->isNotEmpty())
    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="permission-matrix"><i class="fas fa-th text-primary" aria-hidden="true"></i> {{ __('សិទ្ធិតាមម៉ូឌុល') }}</h3>
        </div>
        <div class="matrix-scroll" role="region" tabindex="0" aria-labelledby="permission-matrix">
            <table class="table matrix mb-0" aria-labelledby="permission-matrix">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ម៉ូឌុល') }}</th>
                        @foreach($standard as $action)
                            <th scope="col" class="text-center">{{ $helper::action($action) }}</th>
                        @endforeach
                        <th scope="col">{{ __('សកម្មភាពផ្សេងៗ') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($permissions as $module => $group)
                        @php($actions = $group->keyBy($actionOf))
                        <tr>
                            <th scope="row">{{ $helper::module($module) }}</th>
                            @foreach($standard as $action)
                                <td class="text-center">
                                    @if($actions->has($action))
                                        <i class="fas fa-check-circle text-success" aria-hidden="true" title="{{ $actions[$action]->slug }}"></i>
                                        <span class="sr-only">{{ __('មានសិទ្ធិ') }}</span>
                                    @else
                                        <span class="text-muted" aria-hidden="true">—</span>
                                        <span class="sr-only">{{ __('គ្មានសិទ្ធិ') }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td>
                                @forelse($actions->except($standard) as $action => $permission)
                                    <span class="action-label my-1" title="{{ $permission->slug }}">{{ $helper::action($action) }}</span>
                                @empty
                                    <span class="text-muted">—</span>
                                @endforelse
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection

@if(request()->filled('search'))
    @push('scripts')
    <script>
        $(function () {
            $('#permission-list').DataTable().search(@js(request()->string('search')->value())).draw();
        });
    </script>
    @endpush
@endif
