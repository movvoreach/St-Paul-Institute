@extends('layouts.master')

@section('title', __('វេទិកាពិភាក្សា | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    @include('discussions._styles')
@endpush

@php
    $state = $filters['state'] ?? '';
    $query = fn (array $extra) => array_filter(array_merge(request()->only('course_id', 'q', 'type', 'state'), $extra), fn ($v) => $v !== null && $v !== '');
    $stateTabs = ['' => [__('ទាំងអស់'), 'fa-stream'], 'unanswered' => [__('មិនទាន់ឆ្លើយ'), 'fa-hourglass-half'], 'open' => [__('សំណួរមិនទាន់ដោះស្រាយ'), 'fa-question-circle'],
        'solved' => [__('បានដោះស្រាយ'), 'fa-check-circle'], 'locked' => [__('បានចាក់សោ'), 'fa-lock'], 'hidden' => [__('បានលាក់'), 'fa-eye-slash'], 'mine' => [__('របស់ខ្ញុំ'), 'fa-user']];
@endphp

@section('content')
<div class="lms-page forum">
    @include('partials.lms.head', ['icon' => 'fa-comments', 'title' => __('វេទិកាពិភាក្សា'), 'subtitle' => __('សំណួរ និងការពិភាក្សាតាមវគ្គសិក្សា — គ្រូឆ្លើយ និងគ្រប់គ្រងវគ្គរបស់ខ្លួន (Course discussion forum)')])

    <div class="forum-toolbar">
        <div class="lms-tabs" role="tablist" aria-label="Thread state">
            @foreach ($stateTabs as $value => [$label, $icon])
                <a href="{{ route('discussions.index', $query(['state' => $value ?: null, 'page' => null])) }}" class="{{ $state === $value ? 'active' : '' }}" role="tab" aria-selected="{{ $state === $value ? 'true' : 'false' }}">
                    <i class="fas {{ $icon }}" aria-hidden="true"></i> {{ $label }}
                </a>
            @endforeach
        </div>
        <div class="d-flex flex-wrap" style="gap:8px">
            @if ($isModerator)
                <a href="{{ route('discussions.reports') }}" class="btn-lms-soft">
                    <i class="fas fa-flag text-danger" aria-hidden="true"></i> {{ __('ការរាយការណ៍') }}
                    @if ($stats['reports'])<span class="forum-count-badge">{{ $stats['reports'] }}</span>@endif
                </a>
            @endif
            @if ($postableCourses->isNotEmpty())
                <button type="button" class="btn-lms" data-toggle="modal" data-target="#newThreadModal"><i class="fas fa-plus" aria-hidden="true"></i> {{ __('ការពិភាក្សាថ្មី') }}</button>
            @endif
        </div>
    </div>

    <div class="lms-stats">
        <div class="lms-stat hero"><span class="ico"><i class="fas fa-comments"></i></span><div class="label">{{ __('ការពិភាក្សាទាំងអស់') }}</div><div class="value">{{ $stats['posts'] }}</div></div>
        <div class="lms-stat info"><span class="ico"><i class="fas fa-question"></i></span><div class="label">{{ __('សំណួរ') }}</div><div class="value">{{ $stats['questions'] }}</div></div>
        <div class="lms-stat warn"><span class="ico"><i class="fas fa-hourglass-half"></i></span><div class="label">{{ __('មិនទាន់ឆ្លើយ') }}</div><div class="value">{{ $stats['unanswered'] }}</div></div>
        <div class="lms-stat ok"><span class="ico"><i class="fas fa-check"></i></span><div class="label">{{ __('បានដោះស្រាយ') }}</div><div class="value">{{ $stats['solved'] }}</div></div>
    </div>

    <form method="GET" action="{{ route('discussions.index') }}" class="lms-card lms-filter" role="search">
        @if ($state)<input type="hidden" name="state" value="{{ $state }}">@endif
        @include('partials.lms.course-select')
        <div class="field">
            <label for="type">{{ __('ប្រភេទ') }}</label>
            <select name="type" id="type" class="form-control" onchange="this.form.submit()">
                <option value="">{{ __('ទាំងអស់') }}</option>
                <option value="question" @selected(($filters['type'] ?? '') === 'question')>{{ __('សំណួរ (Question)') }}</option>
                <option value="discussion" @selected(($filters['type'] ?? '') === 'discussion')>{{ __('ការពិភាក្សា (Discussion)') }}</option>
            </select>
        </div>
        <div class="field grow">
            <label for="q">{{ __('ស្វែងរក') }}</label>
            <input type="search" name="q" id="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ចំណងជើង ឬខ្លឹមសារ…') }}">
        </div>
        <button type="submit" class="btn-lms" style="height:42px"><i class="fas fa-search" aria-hidden="true"></i> {{ __('ស្វែងរក') }}</button>
        @if (array_filter($filters))
            <a href="{{ route('discussions.index') }}" class="btn-lms-soft" style="height:42px">{{ __('សម្អាត') }}</a>
        @endif
    </form>

    <div class="lms-card">
        <div class="lms-card-head">
            <h3><i class="fas fa-stream text-primary mr-1" aria-hidden="true"></i> {{ __('ការពិភាក្សា') }} <span class="lms-code ml-1">{{ $posts->total() }}</span></h3>
        </div>
        @forelse ($posts as $post)
            <a href="{{ route('discussions.show', $post) }}" class="thread-row {{ $post->status === 'hidden' ? 'is-hidden' : '' }}">
                <span class="thread-type {{ $post->type }}" title="{{ $post->isQuestion() ? 'Question' : 'Discussion' }}">
                    <i class="fas {{ $post->isQuestion() ? ($post->isResolved() ? 'fa-check' : 'fa-question') : 'fa-comment-dots' }}" aria-hidden="true"></i>
                </span>
                <div class="body">
                    <div class="t">
                        @if ($post->is_pinned)<i class="fas fa-thumbtack text-success mr-1" title="{{ __('បានខ្ទាស់') }}" aria-label="Pinned"></i>@endif
                        {{ $post->title }}
                    </div>
                    <div class="ex">{{ \Illuminate\Support\Str::limit($post->body, 200) }}</div>
                    <div class="meta">
                        @if ($post->isQuestion())
                            <span class="tag {{ $post->isResolved() ? 'ok' : 'warn' }}">{{ $post->isResolved() ? __('បានដោះស្រាយ') : __('សំណួរ') }}</span>
                        @endif
                        @if ($post->is_locked)<span class="tag mute"><i class="fas fa-lock" aria-hidden="true"></i> {{ __('ចាក់សោ') }}</span>@endif
                        @if ($post->status === 'hidden')<span class="tag bad"><i class="fas fa-eye-slash" aria-hidden="true"></i> {{ __('បានលាក់') }}</span>@endif
                        @if ($post->open_reports_count)<span class="tag bad"><i class="fas fa-flag" aria-hidden="true"></i> {{ $post->open_reports_count }} {{ __('របាយការណ៍') }}</span>@endif
                        <span class="lms-code">{{ $post->course?->course_code }}</span>
                        <span><i class="fas fa-user" aria-hidden="true"></i> {{ $personName($post->author) }}</span>
                        @if ($post->lesson)<span><i class="fas fa-book-open" aria-hidden="true"></i> {{ \Illuminate\Support\Str::limit($post->lesson->title, 40) }}</span>@endif
                        <span title="{{ ($post->last_activity_at ?? $post->created_at)->format('d/m/Y H:i') }}"><i class="far fa-clock" aria-hidden="true"></i> {{ ($post->last_activity_at ?? $post->created_at)->diffForHumans() }}</span>
                    </div>
                </div>
                <div class="count {{ $post->replies_count ? '' : 'zero' }}"><b>{{ $post->replies_count }}</b><span>{{ __('ចម្លើយ') }}</span></div>
            </a>
        @empty
            <div class="lms-empty">
                <i class="fas fa-comments" aria-hidden="true"></i>
                @if (array_filter($filters))
                    {{ __('រកមិនឃើញការពិភាក្សាដែលត្រូវនឹងការស្វែងរកទេ។') }} <a href="{{ route('discussions.index') }}">{{ __('មើលទាំងអស់') }}</a>
                @else
                    {{ __('មិនទាន់មានការពិភាក្សាទេ។ និស្សិតអាចសួរសំណួរពីគេហទំព័រនិស្សិត។') }}
                @endif
            </div>
        @endforelse
        @if ($posts->hasPages())
            <div class="lms-card-body">{{ $posts->links('pagination::bootstrap-4') }}</div>
        @endif
    </div>
</div>

@if ($postableCourses->isNotEmpty())
<div class="modal fade" id="newThreadModal" tabindex="-1" role="dialog" aria-labelledby="newThreadTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('discussions.store') }}" class="modal-content forum-modal">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="newThreadTitle"><i class="fas fa-plus-circle text-primary mr-1" aria-hidden="true"></i> {{ __('ការពិភាក្សាថ្មី') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-8">
                        <label for="nt_course">{{ __('វគ្គសិក្សា') }} <span class="text-danger">*</span></label>
                        <select name="course_id" id="nt_course" class="form-control" required>
                            @foreach ($postableCourses as $c)
                                <option value="{{ $c->course_id }}" @selected((int) old('course_id', $courseId) === $c->course_id)>{{ $c->course_code }} — {{ $c->course_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label>{{ __('ប្រភេទ') }}</label>
                        <div class="forum-type-toggle" role="radiogroup">
                            <label><input type="radio" name="type" value="discussion" @checked(old('type', 'discussion') === 'discussion')> <span><i class="fas fa-bullhorn"></i> {{ __('សេចក្ដីជូនដំណឹង / ពិភាក្សា') }}</span></label>
                            <label><input type="radio" name="type" value="question" @checked(old('type') === 'question')> <span><i class="fas fa-question"></i> {{ __('សំណួរ') }}</span></label>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="nt_title">{{ __('ចំណងជើង') }} <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="nt_title" class="form-control" required minlength="5" maxlength="180" value="{{ old('title') }}" placeholder="{{ __('ឧ. ការណែនាំសម្រាប់កិច្ចការទី ២') }}">
                </div>
                <div class="form-group mb-0">
                    <label for="nt_body">{{ __('ខ្លឹមសារ') }} <span class="text-danger">*</span></label>
                    <textarea name="body" id="nt_body" rows="6" class="form-control" required minlength="10" maxlength="10000" placeholder="{{ __('សរសេរខ្លឹមសារ…') }}">{{ old('body') }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('បោះបង់') }}</button>
                <button type="submit" class="btn-lms"><i class="fas fa-paper-plane" aria-hidden="true"></i> {{ __('បង្ហោះ') }}</button>
            </div>
        </form>
    </div>
</div>
@if ($errors->any())
    @push('scripts')<script>$(function () { $('#newThreadModal').modal('show'); });</script>@endpush
@endif
@endif
@endsection
