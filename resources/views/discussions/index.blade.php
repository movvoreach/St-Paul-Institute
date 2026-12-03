@extends('layouts.master')

@section('title', 'វេទិកាពិភាក្សា | LMS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .post-row { display: flex; gap: 14px; padding: 16px 20px; border-bottom: 1px solid #f1f5f9; color: inherit; transition: background-color .15s ease; }
        .post-row:hover { background: #f8fffb; text-decoration: none; color: inherit; }
        .post-row .body { flex: 1; min-width: 0; }
        .post-row .t { font-weight: 700; color: #111827; }
        .post-row .ex { margin-top: 2px; font-size: 13px; color: #6b7280; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .post-row .meta { margin-top: 6px; display: flex; flex-wrap: wrap; gap: 8px; font-size: 12px; color: #94a3b8; }
        .post-row .count { width: 64px; flex-shrink: 0; text-align: center; border-radius: 14px; padding: 8px 0; background: #f1f5f9; }
        .post-row .count b { display: block; font-size: 18px; color: #111827; }
        .post-row .count.zero { background: #fff7ed; }
        .post-row .count span { font-size: 11px; color: #6b7280; }
    </style>
@endpush

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-comments', 'title' => 'វេទិកាពិភាក្សា', 'subtitle' => 'សំណួរ និងការពិភាក្សារបស់និស្សិត តាមវគ្គសិក្សា (Discussion forum)'])

    <form method="GET" action="{{ route('discussions.index') }}" class="lms-card lms-filter">
        @include('partials.lms.course-select')
        <div class="field">
            <label for="q">ស្វែងរក</label>
            <input type="search" name="q" id="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="ចំណងជើង ឬខ្លឹមសារ…" style="width:220px">
        </div>
        <div class="field">
            <label for="status">ស្ថានភាព</label>
            <select name="status" id="status" class="form-control" onchange="this.form.submit()">
                <option value="">ទាំងអស់</option>
                <option value="published" @selected(($filters['status'] ?? '') === 'published')>បានបង្ហាញ</option>
                <option value="hidden" @selected(($filters['status'] ?? '') === 'hidden')>បានលាក់</option>
            </select>
        </div>
        <button type="submit" class="btn-lms-soft" style="height:42px"><i class="fas fa-search"></i></button>
    </form>

    <div class="lms-stats mt-3">
        <div class="lms-stat hero"><span class="ico"><i class="fas fa-comments"></i></span><div class="label">ប្រកាស</div><div class="value">{{ $stats['posts'] }}</div></div>
        <div class="lms-stat info"><span class="ico"><i class="fas fa-reply"></i></span><div class="label">មតិ</div><div class="value">{{ $stats['comments'] }}</div></div>
        <div class="lms-stat warn"><span class="ico"><i class="fas fa-question"></i></span><div class="label">មិនទាន់ឆ្លើយ</div><div class="value">{{ $stats['unanswered'] }}</div></div>
        <div class="lms-stat ok"><span class="ico"><i class="fas fa-thumbtack"></i></span><div class="label">បានខ្ទាស់</div><div class="value">{{ $stats['pinned'] }}</div></div>
    </div>

    <div class="lms-card">
        <div class="lms-card-head"><h3><i class="fas fa-stream text-primary mr-1"></i> ប្រកាសថ្មីៗ</h3></div>
        @forelse ($posts as $post)
            <a href="{{ route('discussions.show', $post) }}" class="post-row">
                <span class="lms-avatar">{{ mb_substr($personName($post->author), 0, 1) }}</span>
                <div class="body">
                    <div class="t">
                        @if ($post->is_pinned)<i class="fas fa-thumbtack text-success mr-1" title="បានខ្ទាស់"></i>@endif
                        {{ $post->title }}
                        @if ($post->status === 'hidden')<span class="pill late ml-1"><i class="fas fa-eye-slash"></i> បានលាក់</span>@endif
                    </div>
                    <div class="ex">{{ $post->body }}</div>
                    <div class="meta">
                        <span><i class="fas fa-user"></i> {{ $personName($post->author) }}</span>
                        <span class="lms-code">{{ $post->course?->course_code }}</span>
                        @if ($post->lesson)<span><i class="fas fa-book-open"></i> {{ \Illuminate\Support\Str::limit($post->lesson->title, 40) }}</span>@endif
                        <span><i class="far fa-clock"></i> {{ $post->created_at->diffForHumans() }}</span>
                    </div>
                </div>
                <div class="count {{ $post->comments_count ? '' : 'zero' }}"><b>{{ $post->comments_count }}</b><span>មតិ</span></div>
            </a>
        @empty
            <div class="lms-empty"><i class="fas fa-comments"></i>មិនទាន់មានការពិភាក្សាទេ។</div>
        @endforelse
        @if ($posts->hasPages())
            <div class="lms-card-body">{{ $posts->links('pagination::bootstrap-4') }}</div>
        @endif
    </div>
</div>
@endsection
