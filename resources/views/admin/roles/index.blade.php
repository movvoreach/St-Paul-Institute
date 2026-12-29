@extends('layouts.master')

@section('title', __('តួនាទី និងសិទ្ធិ | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<style>
    .roles-page .lms-stat { text-decoration: none; }
    .roles-page .lms-stat[aria-current] { box-shadow: inset 0 -3px var(--ui-primary), var(--ui-shadow); }
    .roles-page .lms-stat:focus-visible { outline: 2px solid var(--ui-primary); }
    .roles-page .dataTables_wrapper > .row:nth-child(2) > div { overflow-x: auto; }
    .roles-page .table :is(th,td) { padding: .75rem 1rem; vertical-align: middle; }
    .roles-page .table th { font-size: .86rem; }
    .roles-page .role-name { min-width: 10rem; overflow-wrap: anywhere; }
    .roles-page .role-description { min-width: 12rem; max-width: 32rem; overflow-wrap: anywhere; }
    .roles-page code { color: #526173; font-size: .82rem; overflow-wrap: anywhere; }
    .roles-page .role-actions { display: flex; justify-content: center; gap: .4rem; }
    .roles-page .role-type {
        display: inline-flex; align-items: center; gap: .4rem;
        padding: .2rem .7rem; border-radius: 1rem;
        font-size: .85rem; font-weight: 600; line-height: 1.8;
        color: #156641; background: #dcfce7; white-space: nowrap;
    }
    .roles-page .role-type.system { color: #135baa; background: #eaf3ff; }
    .roles-page .matrix-search { width: min(100%, 20rem); }
    .roles-page .matrix-scroll { max-height: 60vh; overflow: auto; }
    .roles-page .matrix { border-collapse: separate; border-spacing: 0; }
    .roles-page .matrix thead th { position: sticky; top: 0; z-index: 2; min-width: 9rem; }
    .roles-page .matrix tr > th:first-child {
        position: sticky; left: 0; z-index: 1;
        min-width: min(14rem, 45vw); border-right: 1px solid #dee2e6;
    }
    .roles-page .matrix thead tr > th:first-child { z-index: 3; }
    .roles-page .matrix tbody th { background: white; font-weight: 500; }
    .roles-page .matrix tbody tr:hover > :is(td,th) { background: #edf5ff; }
    .roles-page .matrix .module-row th { background: #f0f6fc; color: #145486; font-weight: 600; }
    .roles-page .matrix .module-row span { position: sticky; left: 1rem; }
    @media (max-width: 767.98px) {
        .roles-page .lms-stats { grid-template-columns: repeat(3,minmax(0,1fr)); gap: .5rem; }
        .roles-page .lms-stats .lms-stat { min-height: 0; padding: .75rem .5rem; }
        .roles-page .lms-stat .ico { display: none; }
        .roles-page .lms-card-head :is(.btn-lms,.matrix-search) { width: 100%; }
        .roles-page .table :is(th,td) { padding: .6rem; }
    }
</style>
@endpush

@section('content')
@php
    $type = request()->query('type');
    $type = in_array($type, ['system', 'custom'], true) ? $type : '';
    $systemCount = $roles->where('is_system', true)->count();
    $cards = [
        '' => [__('ទាំងអស់'), $roles->count(), 'fa-users-cog', 'info'],
        'system' => [__('ប្រព័ន្ធ'), $systemCount, 'fa-shield-alt', 'hero'],
        'custom' => [__('ទូទៅ'), $roles->count() - $systemCount, 'fa-user-tag', 'ok'],
    ];
    $visibleRoles = $type === '' ? $roles : $roles->where('is_system', $type === 'system');
@endphp
<div class="lms-page roles-page">
    @include('partials.lms.head', [
        'icon' => 'fa-user-shield', 'title' => __('តួនាទី និងសិទ្ធិ'),
        'subtitle' => __('គ្រប់គ្រងតួនាទី និងប្រៀបធៀបសិទ្ធិ'),
    ])

    <nav class="lms-stats" aria-label="{{ __('ប្រភេទតួនាទី') }}">
        @foreach($cards as $key => [$label, $count, $icon, $tone])
            <a class="lms-stat {{ $tone }}" href="{{ route('admin.roles.index', $key ? ['type' => $key] : []) }}"
               @if($key === $type) aria-current="page" @endif>
                <span class="ico"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>
                <div class="label">{{ $label }}</div>
                <div class="value">{{ number_format($count) }}</div>
            </a>
        @endforeach
    </nav>

    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="roles-title"><i class="fas fa-list text-primary" aria-hidden="true"></i> {{ __('បញ្ជីតួនាទី') }}</h3>
            @can('roles.create')
                @perm('roles.create')
                    <a href="{{ route('admin.roles.create') }}" class="btn-lms">
                        <i class="fas fa-plus" aria-hidden="true"></i> {{ __('បង្កើតតួនាទី') }}
                    </a>
                @endperm
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable w-100 mb-0" aria-labelledby="roles-title">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ល.រ') }}</th>
                        <th scope="col" data-priority="1">{{ __('តួនាទី') }}</th>
                        <th scope="col">{{ __('ការពិពណ៌នា') }}</th>
                        <th scope="col" data-priority="3">{{ __('ប្រភេទ') }}</th>
                        <th scope="col" class="text-center">{{ __('ចំនួនសិទ្ធិ') }}</th>
                        <th scope="col" class="text-center" data-priority="2" data-orderable="false" data-searchable="false">{{ __('សកម្មភាព') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($visibleRoles as $role)
                        <tr>
                            <td class="text-muted">{{ $loop->iteration }}</td>
                            <td class="role-name">
                                <strong>{{ $role->name }}</strong>
                                <code class="d-block">{{ $role->slug }}</code>
                            </td>
                            <td class="role-description">{{ $role->description ?: '—' }}</td>
                            <td>
                                <span class="role-type {{ $role->is_system ? 'system' : '' }}">
                                    <i class="fas {{ $role->is_system ? 'fa-shield-alt' : 'fa-user-tag' }}" aria-hidden="true"></i>
                                    {{ $role->is_system ? __('ប្រព័ន្ធ') : __('ទូទៅ') }}
                                </span>
                            </td>
                            <td class="text-center">{{ $role->permissions->count() }}</td>
                            <td>
                                <div class="role-actions">
                                    @can('roles.update')
                                        @perm('roles.update')
                                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn-icon-action" title="{{ __('កែប្រែ') }}" aria-label="{{ __('កែប្រែ') }} {{ $role->name }}">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @endperm
                                    @endcan
                                    @can('roles.delete')
                                        @unless($role->is_system)
                                            @perm('roles.delete')
                                            <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-inline" onsubmit="return confirm(@js(__('តើអ្នកពិតជាចង់លុបតួនាទីនេះមែនទេ?')));">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-icon-action btn-icon-delete" title="{{ __('លុប') }}" aria-label="{{ __('លុប') }} {{ $role->name }}">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            @endperm
                                        @endunless
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($visibleRoles->isNotEmpty())
    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="matrix-title"><i class="fas fa-th text-primary" aria-hidden="true"></i> {{ __('សិទ្ធិតាមតួនាទី') }}</h3>
            <input id="matrix-search" type="search" class="form-control matrix-search"
                   aria-label="{{ __('ស្វែងរកសិទ្ធិ') }}" aria-controls="role-matrix" placeholder="{{ __('ស្វែងរកសិទ្ធិ ឬផ្នែក…') }}">
        </div>
        <div class="matrix-scroll" tabindex="0" role="region" aria-labelledby="matrix-title">
            <table id="role-matrix" class="table matrix mb-0" aria-labelledby="matrix-title">
                <thead>
                    <tr>
                        <th scope="col">{{ __('សិទ្ធិ') }}</th>
                        @foreach($visibleRoles as $role)
                            <th scope="col" class="text-center">{{ $role->name }}</th>
                        @endforeach
                    </tr>
                </thead>
                @foreach($permissions as $module => $group)
                    <tbody>
                        <tr class="module-row">
                            <th scope="rowgroup" colspan="{{ $visibleRoles->count() + 1 }}">
                                <span>{{ \App\Helpers\PermissionHelper::module($module) }} <small>({{ $module }})</small></span>
                            </th>
                        </tr>
                        @foreach($group as $permission)
                            <tr>
                                <th scope="row"><code>{{ $permission->slug }}</code></th>
                                @foreach($visibleRoles as $role)
                                    <td class="text-center">
                                        @if($role->permissions->contains('id', $permission->id))
                                            <i class="fas fa-check-circle text-success" aria-hidden="true"></i>
                                            <span class="sr-only">{{ __('មានសិទ្ធិ') }}</span>
                                        @else
                                            <span class="text-muted" aria-hidden="true">—</span>
                                            <span class="sr-only">{{ __('គ្មានសិទ្ធិ') }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
        <p id="matrix-empty" class="text-center text-muted mb-0 py-4" role="status" @if($permissions->isNotEmpty()) hidden @endif>{{ __('រកមិនឃើញសិទ្ធិ') }}</p>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('matrix-search')?.addEventListener('input', function () {
        const query = this.value.trim().toLowerCase();
        const table = document.getElementById('role-matrix');
        let found = false;
        for (const group of table.tBodies) {
            const [header, ...rows] = group.rows;
            const moduleMatch = header.textContent.toLowerCase().includes(query);
            let matches = false;
            for (const row of rows) {
                row.hidden = !moduleMatch && !row.cells[0].textContent.toLowerCase().includes(query);
                if (!row.hidden) matches = true;
            }
            group.hidden = !matches;
            if (matches) found = true;
        }
        document.getElementById('matrix-empty').hidden = found;
        table.parentElement.scrollTop = 0;
    });
</script>
@endpush
