@extends('layouts.master')

@section('title', __('កំណត់ហេតុសកម្មភាព | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .al-action { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 99px; font-size: 12px; font-weight: 700; background: #eef7fc; color: #045280; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
        .al-action.archived, .al-action.deleted, .al-action.event_deleted { background: #fee2e2; color: #b91c1c; }
        .al-action.created, .al-action.approved, .al-action.restored, .al-action.event_created { background: #dcfce7; color: #15803d; }
        .al-diff { font-size: 12px; margin-top: 6px; display: none; }
        .al-diff.open { display: block; }
        .al-diff table { width: 100%; border: 1px solid #eef0f4; border-radius: 8px; }
        .al-diff td { padding: 4px 8px; border-bottom: 1px solid #f1f5f9; vertical-align: top; word-break: break-word; }
        .al-diff .old { color: #b91c1c; text-decoration: line-through; }
        .al-diff .new { color: #15803d; }
        .al-toggle { font-size: 12px; background: none; border: 0; padding: 0; color: #0568a0; cursor: pointer; }
    </style>
@endpush

@php
    $fmt = fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (is_bool($v) ? ($v ? 'true' : 'false') : (string) ($v ?? '—'));
@endphp

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-history', 'title' => __('កំណត់ហេតុសកម្មភាព'), 'subtitle' => __('នរណាធ្វើអ្វី និងពេលណា — មិនរក្សាទុកពាក្យសម្ងាត់ ឬ token ទេ (Audit log)')])

    <div class="lms-stats">
        <div class="lms-stat hero"><span class="ico"><i class="fas fa-history"></i></span><div class="label">{{ __('កំណត់ហេតុទាំងអស់') }}</div><div class="value">{{ number_format($total) }}</div></div>
        <div class="lms-stat info"><span class="ico"><i class="fas fa-calendar-day"></i></span><div class="label">{{ __('ថ្ងៃនេះ') }}</div><div class="value">{{ $today }}</div></div>
        <div class="lms-stat ok"><span class="ico"><i class="fas fa-users"></i></span><div class="label">{{ __('អ្នកប្រើប្រាស់') }}</div><div class="value">{{ $actors->count() }}</div></div>
    </div>

    <form method="GET" class="lms-card lms-filter" role="search">
        <div class="field">
            <label for="action">{{ __('ផ្នែក') }}</label>
            <select name="action" id="action" class="form-control" onchange="this.form.submit()">
                <option value="">{{ __('ទាំងអស់') }}</option>
                @foreach ($groups as $g)
                    <option value="{{ $g }}" @selected(($filters['action'] ?? '') === $g)>{{ $g }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="user_id">{{ __('អ្នកធ្វើ') }}</label>
            <select name="user_id" id="user_id" class="form-control" onchange="this.form.submit()">
                <option value="">{{ __('ទាំងអស់') }}</option>
                @foreach ($actors as $a)
                    <option value="{{ $a->id }}" @selected(($filters['user_id'] ?? '') == $a->id)>{{ $a->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field"><label for="from">{{ __('ពី') }}</label><input type="date" name="from" id="from" class="form-control" value="{{ $filters['from'] ?? '' }}"></div>
        <div class="field"><label for="to">{{ __('ដល់') }}</label><input type="date" name="to" id="to" class="form-control" value="{{ $filters['to'] ?? '' }}"></div>
        <div class="field grow"><label for="q">{{ __('ស្វែងរក') }}</label><input type="search" name="q" id="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ការពិពណ៌នា…') }}"></div>
        <button type="submit" class="btn-lms" style="height:42px"><i class="fas fa-search" aria-hidden="true"></i></button>
        @if (array_filter($filters))<a href="{{ route('audit-logs.index') }}" class="btn-lms-soft" style="height:42px">{{ __('សម្អាត') }}</a>@endif
    </form>

    <div class="lms-card">
        <div class="table-responsive">
            <table class="lms-table">
                <thead><tr><th>{{ __('ពេលវេលា') }}</th><th>{{ __('អ្នកធ្វើ') }}</th><th>{{ __('សកម្មភាព') }}</th><th>{{ __('ការពិពណ៌នា') }}</th><th>IP</th></tr></thead>
                <tbody>
                @forelse ($logs as $log)
                    @php $keys = collect(array_keys(($log->old_values ?? []) + ($log->new_values ?? []))); @endphp
                    <tr>
                        <td style="white-space:nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}<div class="lms-muted small">{{ $log->created_at?->diffForHumans() }}</div></td>
                        <td>{{ $log->user?->name ?? __('ប្រព័ន្ធ') }}</td>
                        <td><span class="al-action {{ \Illuminate\Support\Str::after($log->action, '.') }}">{{ $log->action }}</span>
                            @if ($log->auditable_type)<div class="lms-muted small">{{ $log->auditable_type }} #{{ $log->auditable_id }}</div>@endif</td>
                        <td>
                            {{ $log->description ?? '—' }}
                            @if ($keys->isNotEmpty())
                                <div><button type="button" class="al-toggle" onclick="this.parentNode.nextElementSibling.classList.toggle('open')"><i class="fas fa-exchange-alt"></i> {{ __('ការផ្លាស់ប្ដូរ') }} ({{ $keys->count() }})</button></div>
                                <div class="al-diff"><table>
                                    @foreach ($keys as $k)
                                        <tr><td class="lms-muted" style="width:30%">{{ $k }}</td>
                                            <td>@if (array_key_exists($k, $log->old_values ?? []))<span class="old">{{ \Illuminate\Support\Str::limit($fmt($log->old_values[$k]), 120) }}</span><br>@endif
                                                @if (array_key_exists($k, $log->new_values ?? []))<span class="new">{{ \Illuminate\Support\Str::limit($fmt($log->new_values[$k]), 120) }}</span>@endif</td></tr>
                                    @endforeach
                                </table></div>
                            @endif
                        </td>
                        <td class="lms-muted small">{{ $log->ip_address ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="lms-empty"><i class="fas fa-history" aria-hidden="true"></i> {{ __('មិនទាន់មានកំណត់ហេតុទេ។') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="lms-card-body">{{ $logs->links('pagination::bootstrap-4') }}</div>
        @endif
    </div>
</div>
@endsection
