@extends('layouts.master')

@section('title', __('ការរាយការណ៍ | វេទិកាពិភាក្សា'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    @include('discussions._styles')
    <style>
        .report-item { display: grid; grid-template-columns: 1fr auto; gap: 14px; padding: 16px 20px; border-bottom: 1px solid #f1f5f9; }
        .report-item blockquote { margin: 8px 0 0; padding: 10px 12px; border-left: 3px solid #fda4af; background: #fff1f2; border-radius: 4px 10px 10px 4px; color: #374151; white-space: pre-line; overflow-wrap: anywhere; font-size: 14px; }
        .report-item .acts { display: flex; flex-direction: column; gap: 6px; min-width: 150px; }
        @media (max-width: 767.98px) { .report-item { grid-template-columns: 1fr; } .report-item .acts { flex-direction: row; flex-wrap: wrap; } }
    </style>
@endpush

@php $statusLabels = ['open' => __('កំពុងរង់ចាំ'), 'resolved' => __('បានដោះស្រាយ'), 'dismissed' => __('បានច្រានចោល')]; @endphp

@section('content')
<div class="lms-page forum">
    @include('partials.lms.head', ['icon' => 'fa-flag', 'title' => __('ការរាយការណ៍ខ្លឹមសារ'), 'subtitle' => __('ពិនិត្យខ្លឹមសារដែលអ្នកប្រើបានរាយការណ៍ថាមិនសមរម្យ (Reported content)'),
        'crumbs' => [__('វេទិកាពិភាក្សា') => route('discussions.index'), __('ការរាយការណ៍') => null]])

    <div class="forum-toolbar">
        <div class="lms-tabs" role="tablist">
            @foreach ($statusLabels as $value => $label)
                <a href="{{ route('discussions.reports', array_filter(['status' => $value, 'course_id' => $courseId])) }}" class="{{ $status === $value ? 'active' : '' }}" role="tab" aria-selected="{{ $status === $value ? 'true' : 'false' }}">
                    {{ $label }} @if ($value === 'open' && ($counts['open'] ?? 0))<span class="count">{{ $counts['open'] }}</span>@else <span class="lms-muted">{{ $counts[$value] ?? 0 }}</span>@endif
                </a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('discussions.reports') }}" class="d-flex" style="gap:8px">
            <input type="hidden" name="status" value="{{ $status }}">
            <label class="sr-only" for="course_id">{{ __('វគ្គសិក្សា') }}</label>
            <select name="course_id" id="course_id" class="form-control" onchange="this.form.submit()" style="min-width:240px">
                <option value="">{{ __('វគ្គសិក្សាទាំងអស់') }}</option>
                @foreach ($courses as $c)
                    <option value="{{ $c->course_id }}" @selected($courseId === $c->course_id)>{{ $c->course_code }} — {{ $c->course_name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="lms-card">
        @forelse ($reports as $report)
            @php $target = $report->comment ?? $report->post; @endphp
            <div class="report-item">
                <div>
                    <div class="d-flex flex-wrap align-items-center" style="gap:8px;font-size:13px">
                        <span class="tag bad"><i class="fas fa-flag" aria-hidden="true"></i> {{ $report->reasonLabel() }}</span>
                        <span class="tag mute">{{ $report->comment ? __('ចម្លើយ') : __('ការពិភាក្សា') }}</span>
                        <span class="lms-code">{{ $report->post?->course?->course_code }}</span>
                        <span class="lms-muted">{{ __('រាយការណ៍ដោយ') }} <b>{{ $personName($report->reporter) }}</b> · {{ $report->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="mt-2" style="font-weight:700">
                        @if ($report->post && ! $report->post->trashed())
                            <a href="{{ route('discussions.show', $report->post) }}{{ $report->comment ? '#comment-'.$report->comment->discussion_comment_id : '' }}">{{ $report->post->title }}</a>
                        @else
                            {{ $report->post?->title ?? '—' }} <span class="tag mute">{{ __('បានលុប') }}</span>
                        @endif
                    </div>
                    <blockquote>
                        <span class="lms-muted" style="font-size:12px">{{ $personName($target?->author) }}:</span>
                        {{ \Illuminate\Support\Str::limit($target?->body ?? '', 500) }}
                        @if ($target?->trashed())<span class="tag mute">{{ __('បានលុប') }}</span>@elseif ($target?->status === 'hidden')<span class="tag bad">{{ __('បានលាក់') }}</span>@endif
                    </blockquote>
                    @if ($report->details)<div class="mt-2 lms-muted" style="font-size:13px"><i class="fas fa-comment-alt" aria-hidden="true"></i> {{ $report->details }}</div>@endif
                    @if ($report->status !== 'open')
                        <div class="mt-2 lms-muted" style="font-size:12px">{{ $statusLabels[$report->status] }} {{ __('ដោយ') }} {{ $personName($report->handler) }} · {{ $report->handled_at?->format('d/m/Y H:i') }} · {{ $report->action_taken }}</div>
                    @endif
                </div>
                @if ($report->status === 'open')
                    <div class="acts">
                        <form method="POST" action="{{ route('discussions.reports.handle', $report) }}">@csrf
                            <button type="submit" name="action" value="hide" class="btn-lms w-100 justify-content-center"><i class="fas fa-eye-slash" aria-hidden="true"></i> {{ __('លាក់ខ្លឹមសារ') }}</button>
                        </form>
                        <form method="POST" action="{{ route('discussions.reports.handle', $report) }}" onsubmit="return confirm(@js(__('លុបខ្លឹមសារនេះ? (Delete this content?)')))">@csrf
                            <button type="submit" name="action" value="delete" class="btn-lms-soft w-100 justify-content-center"><i class="fas fa-trash text-danger" aria-hidden="true"></i> {{ __('លុប') }}</button>
                        </form>
                        <form method="POST" action="{{ route('discussions.reports.handle', $report) }}">@csrf
                            <button type="submit" name="action" value="dismiss" class="btn-lms-soft w-100 justify-content-center"><i class="fas fa-times" aria-hidden="true"></i> {{ __('ច្រានចោល') }}</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="lms-empty"><i class="fas fa-shield-alt" aria-hidden="true"></i>{{ $status === 'open' ? __('គ្មានការរាយការណ៍ដែលរង់ចាំទេ។ ល្អណាស់!') : __('មិនមានទិន្នន័យ។') }}</div>
        @endforelse
        @if ($reports->hasPages())
            <div class="lms-card-body">{{ $reports->links('pagination::bootstrap-4') }}</div>
        @endif
    </div>
</div>
@endsection
