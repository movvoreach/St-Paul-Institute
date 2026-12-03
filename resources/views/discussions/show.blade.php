@extends('layouts.master')

@section('title', $post->title.' | វេទិកាពិភាក្សា')

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .thread-item { display: flex; gap: 12px; padding: 16px 0; }
        .thread-item + .thread-item { border-top: 1px solid #f1f5f9; }
        .thread-item .bubble { flex: 1; min-width: 0; }
        .thread-item .who { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 13px; }
        .thread-item .who b { color: #111827; }
        .thread-item .text { margin-top: 6px; padding: 12px 14px; border-radius: 4px 14px 14px 14px; background: #f8fafc; white-space: pre-line; color: #374151; }
        .thread-item.staff .text { background: #eef7fc; border: 1px solid #d6ecf8; }
        .role-tag { padding: 1px 8px; border-radius: 99px; background: #d6ecf8; color: #045280; font-size: 11px; font-weight: 700; }
        .post-body { font-size: 15px; line-height: 1.8; color: #1f2937; white-space: pre-line; }
    </style>
@endpush

@php
    $isStaffUser = fn ($u) => $u && $u->isStaff();
@endphp

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-comments', 'title' => 'វេទិកាពិភាក្សា', 'subtitle' => $post->course?->course_code.' · '.$post->course?->course_name,
        'crumbs' => ['វេទិកាពិភាក្សា' => route('discussions.index'), \Illuminate\Support\Str::limit($post->title, 30) => null]])

    <div class="lms-grid">
        <div>
            <div class="lms-card">
                <div class="lms-card-body">
                    <div class="d-flex flex-wrap justify-content-between" style="gap:10px">
                        <div class="lms-person">
                            <span class="lms-avatar">{{ mb_substr($personName($post->author), 0, 1) }}</span>
                            <div>
                                <div class="kh">{{ $personName($post->author) }} @if ($isStaffUser($post->author))<span class="role-tag">គ្រូ</span>@endif</div>
                                <div class="latin">{{ $post->created_at->format('d/m/Y H:i') }} · {{ $post->created_at->diffForHumans() }}</div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap" style="gap:6px">
                            @if ($post->is_pinned)<span class="pill on-time"><i class="fas fa-thumbtack"></i> បានខ្ទាស់</span>@endif
                            @if ($post->status === 'hidden')<span class="pill late"><i class="fas fa-eye-slash"></i> បានលាក់ពីនិស្សិត</span>@endif
                        </div>
                    </div>
                    <h2 class="mt-3 mb-2" style="font-size:1.35rem">{{ $post->title }}</h2>
                    <div class="post-body">{{ $post->body }}</div>
                    @if ($post->image_path)
                        <img src="{{ asset('storage/'.$post->image_path) }}" alt="" class="mt-3" style="max-width:100%;border-radius:14px">
                    @endif
                </div>
            </div>

            <div class="lms-card">
                <div class="lms-card-head"><h3><i class="fas fa-reply-all text-primary mr-1"></i> មតិ <span class="lms-code ml-1">{{ $post->comments->count() }}</span></h3></div>
                <div class="lms-card-body" style="padding-top:4px;padding-bottom:4px">
                    @forelse ($post->comments as $comment)
                        <div class="thread-item {{ $isStaffUser($comment->author) ? 'staff' : '' }}" id="comment-{{ $comment->discussion_comment_id }}">
                            <span class="lms-avatar" style="width:36px;height:36px">{{ mb_substr($personName($comment->author), 0, 1) }}</span>
                            <div class="bubble">
                                <div class="who">
                                    <b>{{ $personName($comment->author) }}</b>
                                    @if ($isStaffUser($comment->author))<span class="role-tag">គ្រូ</span>@endif
                                    <span class="lms-muted" style="font-size:12px">{{ $comment->created_at->diffForHumans() }}</span>
                                    @perm('contents.delete')
                                        <form method="POST" action="{{ route('discussions.comments.destroy', $comment) }}" class="ml-auto" onsubmit="return confirm('លុបមតិនេះ?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-link btn-sm p-0 text-danger" title="លុប"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endperm
                                </div>
                                <div class="text">{{ $comment->body }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="lms-empty" style="padding:24px"><i class="fas fa-comment-dots"></i>មិនទាន់មានមតិទេ — ជួយឆ្លើយជាមុនសិន!</div>
                    @endforelse
                </div>
                <form method="POST" action="{{ route('discussions.reply', $post) }}" class="lms-card-body" style="border-top:1px solid #f1f5f9">
                    @csrf
                    <label for="reply" style="font-weight:700;font-size:13px">ឆ្លើយតប</label>
                    <textarea name="body" id="reply" rows="3" class="form-control @error('body') is-invalid @enderror" required minlength="2" maxlength="5000" placeholder="សរសេរចម្លើយរបស់អ្នក…" style="border-radius:12px">{{ old('body') }}</textarea>
                    <div class="d-flex justify-content-end mt-2"><button type="submit" class="btn-lms"><i class="fas fa-paper-plane"></i> ផ្ញើ</button></div>
                </form>
            </div>
        </div>

        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-info-circle text-primary mr-1"></i> ព័ត៌មាន</h3></div>
            <div class="lms-card-body">
                <div class="lms-muted" style="font-size:12px">វគ្គសិក្សា</div>
                <div style="font-weight:700">{{ $post->course?->course_name }}</div>
                @if ($post->lesson)
                    <div class="lms-muted mt-3" style="font-size:12px">មេរៀន</div>
                    <div style="font-weight:600">{{ $post->lesson->title }}</div>
                @endif
                @perm('contents.update')
                    <hr>
                    <form method="POST" action="{{ route('discussions.update', $post) }}" class="d-grid" style="display:grid;gap:8px">
                        @csrf @method('PATCH')
                        <button type="submit" name="action" value="{{ $post->is_pinned ? 'unpin' : 'pin' }}" class="btn-lms-soft"><i class="fas fa-thumbtack text-success"></i> {{ $post->is_pinned ? 'ដកការខ្ទាស់' : 'ខ្ទាស់ប្រកាស' }}</button>
                        <button type="submit" name="action" value="{{ $post->status === 'hidden' ? 'publish' : 'hide' }}" class="btn-lms-soft"><i class="fas {{ $post->status === 'hidden' ? 'fa-eye' : 'fa-eye-slash' }} text-warning"></i> {{ $post->status === 'hidden' ? 'បង្ហាញវិញ' : 'លាក់ពីនិស្សិត' }}</button>
                    </form>
                @endperm
                @perm('contents.delete')
                    <form method="POST" action="{{ route('discussions.destroy', $post) }}" class="mt-2" onsubmit="return confirm('លុបប្រកាស និងមតិទាំងអស់?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-lms-soft w-100 justify-content-center"><i class="fas fa-trash text-danger"></i> លុបប្រកាស</button>
                    </form>
                @endperm
            </div>
        </div>
    </div>
</div>
@endsection
