@extends('layouts.master')

@section('title', __('ការជូនដំណឹង | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .nt-row { display: flex; gap: 14px; padding: 14px 18px; border-bottom: 1px solid #f1f5f9; color: inherit; text-decoration: none; transition: background .15s; }
        .nt-row:hover { background: #f8fafc; text-decoration: none; color: inherit; }
        .nt-row.unread { background: #f5faff; }
        .nt-row .ic { flex: 0 0 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: #eef7fc; color: #0568a0; }
        .nt-row .ic.report { background: #fee2e2; color: #b91c1c; }
        .nt-row .ic.accepted { background: #dcfce7; color: #15803d; }
        .nt-row .ic.reminder { background: #fef3c7; color: #b45309; }
        .nt-row .b { flex: 1; min-width: 0; }
        .nt-row .t { font-weight: 600; color: #1e293b; }
        .nt-row .m { font-size: 13px; color: #64748b; }
        .nt-row .dot { width: 9px; height: 9px; border-radius: 50%; background: #0568a0; margin-top: 8px; flex: 0 0 9px; }
    </style>
@endpush

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-bell', 'title' => __('ការជូនដំណឹង'), 'subtitle' => __('ចម្លើយក្នុងវេទិកា ការរាយការណ៍ និងការរំលឹកប្រតិទិន (Notifications)')])

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:10px">
        <div class="lms-tabs" role="tablist">
            <a href="{{ route('notifications.index') }}" class="{{ $filter === 'all' ? 'active' : '' }}">{{ __('ទាំងអស់') }}</a>
            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="{{ $filter === 'unread' ? 'active' : '' }}">{{ __('មិនទាន់អាន') }} <span class="count">{{ $unread }}</span></a>
        </div>
        @if ($unread)
            <form method="POST" action="{{ route('notifications.read_all') }}">@csrf
                <button class="btn-lms-soft"><i class="fas fa-check-double" aria-hidden="true"></i> {{ __('សម្គាល់ថាបានអានទាំងអស់') }}</button>
            </form>
        @endif
    </div>

    <div class="lms-card">
        @forelse ($notifications as $n)
            @php
                $d = $n->data;
                $kind = \Illuminate\Support\Str::afterLast($d['kind'] ?? 'info', '.');
                $icon = $d['icon'] ?? 'fa-bell';
            @endphp
            <a href="{{ route('notifications.open', $n->id) }}" class="nt-row {{ $n->read_at ? '' : 'unread' }}">
                <span class="ic {{ $kind }}"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>
                <span class="b">
                    <span class="t d-block">{{ $d['title'] ?? __('ការជូនដំណឹង') }}</span>
                    @if (! empty($d['body']))<span class="m d-block">{{ $d['body'] }}</span>@endif
                    <span class="m d-block" title="{{ $n->created_at->format('d/m/Y H:i') }}"><i class="far fa-clock" aria-hidden="true"></i> {{ $n->created_at->diffForHumans() }}</span>
                </span>
                @unless ($n->read_at)<span class="dot" aria-label="Unread"></span>@endunless
            </a>
        @empty
            <div class="lms-empty"><i class="far fa-bell-slash" aria-hidden="true"></i> {{ $filter === 'unread' ? __('អ្នកបានអានការជូនដំណឹងទាំងអស់ហើយ។') : __('មិនទាន់មានការជូនដំណឹងទេ។') }}</div>
        @endforelse
        @if ($notifications->hasPages())
            <div class="lms-card-body">{{ $notifications->links('pagination::bootstrap-4') }}</div>
        @endif
    </div>
</div>
@endsection
