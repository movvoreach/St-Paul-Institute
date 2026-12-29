@extends('layouts.master')

@section('title', __('អ្នកប្រើប្រាស់ | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<style>
    .users-page .lms-stat { text-decoration: none; }
    .users-page .lms-stat[aria-current] { box-shadow: inset 0 -3px var(--ui-primary), var(--ui-shadow); }
    .users-page .lms-stat:focus-visible { outline: 2px solid var(--ui-primary); }
    .users-page .dataTables_wrapper > .row:nth-child(2) > div { overflow-x: auto; }
    .users-page .users-table :is(th,td) { padding: .8rem 1rem; vertical-align: middle; }
    .users-page .users-table th { font-size: .85rem; white-space: nowrap; }
    .users-page .user-identity, .users-page .user-actions { display: flex; align-items: center; gap: .75rem; }
    .users-page .user-identity { min-width: 11rem; overflow-wrap: anywhere; line-height: 1.65; }
    .users-page .user-initial {
        display: grid;
        place-items: center;
        flex: 0 0 2.5rem;
        height: 2.5rem;
        border-radius: 50%;
        background: #eaf3ff;
        color: #135baa;
        font-weight: 600;
    }
    .users-page .user-email { min-width: 11rem; overflow-wrap: anywhere; }
    .users-page .user-actions { justify-content: center; gap: .35rem; }
    .users-page .account-state {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        padding: .2rem .65rem;
        border-radius: 1rem;
        white-space: nowrap;
        background: #edf1f5;
        color: #475569;
        font-size: .84rem;
        font-weight: 600;
        line-height: 1.8;
    }
    .users-page .account-state::before { content: ''; width: .45rem; height: .45rem; border-radius: 50%; background: currentColor; }
    .users-page .account-state.active { background: #dcfce7; color: #156641; }
    .users-page .account-state.pending { background: #fff3cf; color: #884700; }
    @media (max-width: 767.98px) {
        .users-page .lms-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .users-page .lms-stats .lms-stat { min-height: 0; padding: .8rem; }
        .users-page .lms-stat .ico { display: none; }
        .users-page .lms-card-head .btn-lms { width: 100%; }
    }
</style>
@endpush

@section('content')
@php
    $states = [
        '' => [__('ទាំងអស់'), 'info', 'fa-users'],
        'active' => [__('សកម្ម'), 'ok', 'fa-user-check'],
        'pending' => [__('រង់ចាំអនុម័ត'), 'warn', 'fa-user-clock'],
        'archived' => [__('បានបិទ'), 'mute', 'fa-user-lock'],
    ];
@endphp
<div class="lms-page users-page">
    @include('partials.lms.head', [
        'icon' => 'fa-users-cog',
        'title' => __('អ្នកប្រើប្រាស់'),
        'subtitle' => __('គ្រប់គ្រងគណនី និងតួនាទី'),
    ])

    <nav class="lms-stats" aria-label="{{ __('ស្ថានភាពគណនី') }}">
        @foreach($states as $key => [$label, $tone, $icon])
            <a class="lms-stat {{ $tone }}" href="{{ route('users.index', $key === '' ? [] : ['account' => $key]) }}"
               @if(($account ?? '') === $key) aria-current="page" @endif>
                <span class="ico"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>
                <div class="label">{{ $label }}</div>
                <div class="value">{{ number_format($key === '' ? $accountCounts->sum() : ($accountCounts[$key] ?? 0)) }}</div>
            </a>
        @endforeach
    </nav>

    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="users-title"><i class="fas fa-list text-primary" aria-hidden="true"></i> {{ __('បញ្ជីអ្នកប្រើប្រាស់') }}</h3>
            @perm('users.create')
                <a href="{{ route('users.create') }}" class="btn-lms">
                    <i class="fas fa-plus" aria-hidden="true"></i> {{ __('បង្កើតអ្នកប្រើប្រាស់') }}
                </a>
            @endperm
        </div>
        <div class="table-responsive">
            <table class="table table-hover users-table datatable w-100 mb-0" aria-labelledby="users-title">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ល.រ') }}</th>
                        <th scope="col" data-priority="1">{{ __('អ្នកប្រើប្រាស់') }}</th>
                        <th scope="col">{{ __('អ៊ីមែល') }}</th>
                        <th scope="col" data-priority="3">{{ __('ស្ថានភាព') }}</th>
                        <th scope="col">{{ __('ថ្ងៃបង្កើត') }}</th>
                        <th scope="col" class="text-center" data-priority="2" data-orderable="false" data-searchable="false">{{ __('សកម្មភាព') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        @php
                            $displayName = $user->khmer_name ?: ($user->latin_name ?: $user->email);
                            $state = $user->account_status;
                        @endphp
                        <tr>
                            <td class="text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <div class="user-identity">
                                    <span class="user-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($displayName ?: '?', 0, 1)) }}</span>
                                    <div>
                                        <strong>{{ $displayName }}</strong>
                                        @if($user->khmer_name && $user->latin_name)
                                            <small class="d-block text-muted">{{ $user->latin_name }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="user-email">{{ $user->email }}</td>
                            <td><span class="account-state {{ $state }}">{{ $state ? ($states[$state][0] ?? $state) : '—' }}</span></td>
                            <td class="text-nowrap" data-order="{{ $user->created_at?->timestamp ?? 0 }}">{{ $user->created_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                <div class="user-actions">
                                    @can('roles.view')
                                        @perm('roles.view')
                                        <a href="{{ route('admin.users.roles.edit', $user) }}" class="btn-icon-action text-primary" title="{{ __('កំណត់តួនាទី') }}" aria-label="{{ __('កំណត់តួនាទី') }}">
                                            <i class="fas fa-user-shield"></i>
                                        </a>
                                        @endperm
                                    @endcan
                                    @perm('users.update')
                                    <a href="{{ route('users.edit', $user) }}" class="btn-icon-action btn-icon-edit" title="{{ __('កែប្រែ') }}" aria-label="{{ __('កែប្រែ') }}">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @endperm
                                    @if ($user->account_status === 'pending')
                                        @perm('users.update')
                                        <form action="{{ route('users.approve', $user) }}" method="POST" class="d-inline" onsubmit="return confirm(@js(__('អនុម័តគណនីនេះ? (Approve this account?)')));">
                                            @csrf
                                            <button type="submit" class="btn-icon-action text-success" title="{{ __('អនុម័ត (Approve)') }}" aria-label="Approve account">
                                                <i class="fas fa-user-check"></i>
                                            </button>
                                        </form>
                                        @endperm
                                    @endif
                                    @perm('users.delete')
                                    @if ($user->account_status === 'archived')
                                    <form action="{{ route('users.restore', $user) }}" method="POST" class="d-inline" onsubmit="return confirm(@js(__('បើកគណនីនេះវិញ? (Restore this account?)')));">
                                        @csrf
                                        <button type="submit" class="btn-icon-action btn-icon-edit" title="{{ __('បើកវិញ (Restore)') }}" aria-label="Restore account">
                                            <i class="fas fa-undo"></i>
                                        </button>
                                    </form>
                                    @elseif (! $user->is(auth()->user()))
                                    <form action="{{ route('users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm(@js(__('បិទគណនីនេះ? អ្នកប្រើនឹងមិនអាចចូលបានទៀតទេ ប៉ុន្តែទិន្នន័យទាំងអស់នៅដដែល។')));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-icon-action btn-icon-delete" title="{{ $user->account_status === 'pending' ? __('បដិសេធ (Reject)') : __('បិទគណនី (Archive)') }}" aria-label="{{ $user->account_status === 'pending' ? __('បដិសេធ') : __('បិទគណនី') }}">
                                            <i class="fas {{ $user->account_status === 'pending' ? 'fa-user-times' : 'fa-archive' }}"></i>
                                        </button>
                                    </form>
                                    @endif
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
