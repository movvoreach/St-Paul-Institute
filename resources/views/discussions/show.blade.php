@extends('layouts.master')

@section('title', $post->title.__(' | វេទិកាពិភាក្សា'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    @include('discussions._styles')
@endpush

@php
    $badge = function ($u) {
        if (! $u) return null;
        $slugs = $u->roles->pluck('slug');
        if ($slugs->intersect(['super-admin', 'admin'])->isNotEmpty()) return ['admin', __('អ្នកគ្រប់គ្រង')];
        if ($slugs->intersect(['instructor', 'teacher', 'course-manager'])->isNotEmpty()) return ['teacher', __('គ្រូ')];
        return null;
    };
    // Two levels: top-level replies, and every answer below them grouped under their top-level reply.
    $byId = $post->comments->keyBy('discussion_comment_id');
    $rootOf = function ($c) use ($byId) {
        $guard = 0;
        while ($c->parent_comment_id && isset($byId[$c->parent_comment_id]) && $guard++ < 50) { $c = $byId[$c->parent_comment_id]; }
        return $c->discussion_comment_id;
    };
    $roots = $post->comments->filter(fn ($c) => $rootOf($c) === $c->discussion_comment_id);
    $children = $post->comments->reject(fn ($c) => $rootOf($c) === $c->discussion_comment_id)->groupBy(fn ($c) => $rootOf($c));
    $me = auth()->user();
@endphp

@section('content')
<div class="lms-page forum">
    @include('partials.lms.head', ['icon' => 'fa-comments', 'title' => __('វេទិកាពិភាក្សា'), 'subtitle' => $post->course?->course_code.' · '.$post->course?->course_name,
        'crumbs' => [__('វេទិកាពិភាក្សា') => route('discussions.index'), \Illuminate\Support\Str::limit($post->title, 30) => null]])

    <div class="lms-grid">
        <div>
            <article class="lms-card" aria-labelledby="post-title">
                <div class="lms-card-body">
                    <div class="d-flex flex-wrap justify-content-between" style="gap:10px">
                        <div class="lms-person">
                            <span class="lms-avatar">{{ mb_substr($personName($post->author), 0, 1) }}</span>
                            <div>
                                <div class="kh">{{ $personName($post->author) }}
                                    @if ($b = $badge($post->author))<span class="role-tag {{ $b[0] }}">{{ $b[1] }}</span>@endif
                                </div>
                                <div class="latin">{{ $post->created_at->format('d/m/Y H:i') }} · {{ $post->created_at->diffForHumans() }}</div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-start" style="gap:6px">
                            <span class="tag {{ $post->isQuestion() ? 'warn' : 'info' }}">{{ $post->isQuestion() ? __('សំណួរ') : __('ការពិភាក្សា') }}</span>
                            @if ($post->isResolved())<span class="tag ok"><i class="fas fa-check" aria-hidden="true"></i> {{ __('បានដោះស្រាយ') }}</span>@endif
                            @if ($post->is_pinned)<span class="tag ok"><i class="fas fa-thumbtack" aria-hidden="true"></i> {{ __('បានខ្ទាស់') }}</span>@endif
                            @if ($post->is_locked)<span class="tag mute"><i class="fas fa-lock" aria-hidden="true"></i> {{ __('បានចាក់សោ') }}</span>@endif
                            @if ($post->status === 'hidden')<span class="tag bad"><i class="fas fa-eye-slash" aria-hidden="true"></i> {{ __('បានលាក់ពីនិស្សិត') }}</span>@endif
                            @if ($post->open_reports_count)<a href="{{ route('discussions.reports') }}" class="tag bad"><i class="fas fa-flag" aria-hidden="true"></i> {{ $post->open_reports_count }} {{ __('របាយការណ៍') }}</a>@endif
                        </div>
                    </div>
                    <h2 id="post-title" class="mt-3 mb-2" style="font-size:1.35rem">{{ $post->title }}</h2>
                    <div class="post-body">{{ $post->body }}</div>
                    @if ($post->image_path)
                        <img src="{{ asset('storage/'.$post->image_path) }}" alt="" class="mt-3" style="max-width:100%;border-radius:14px">
                    @endif
                    @if (Gate::allows('report', $post))
                        <div class="mt-3"><button type="button" class="btn btn-link btn-sm p-0 text-muted" data-report="" data-toggle="modal" data-target="#reportModal"><i class="far fa-flag" aria-hidden="true"></i> {{ __('រាយការណ៍') }}</button></div>
                    @endif
                </div>
            </article>

            <section class="lms-card" aria-labelledby="replies-title">
                <div class="lms-card-head">
                    <h3 id="replies-title"><i class="fas fa-reply-all text-primary mr-1" aria-hidden="true"></i> {{ __('ចម្លើយ') }} <span class="lms-code ml-1">{{ $post->comments->where('status', 'published')->count() }}</span></h3>
                </div>
                <div class="lms-card-body" style="padding-top:4px;padding-bottom:4px">
                    @forelse ($roots as $root)
                        @foreach (collect([$root])->merge($children[$root->discussion_comment_id] ?? []) as $comment)
                            @if ($loop->index === 1)<div class="reply-children">@endif
                            @php
                                $b = $badge($comment->author);
                                $accepted = $post->accepted_comment_id === $comment->discussion_comment_id;
                            @endphp
                            <div class="reply {{ $b ? 'staff' : '' }} {{ $accepted ? 'accepted' : '' }} {{ $comment->status === 'hidden' ? 'hidden-reply' : '' }}" id="comment-{{ $comment->discussion_comment_id }}">
                                <span class="lms-avatar" style="width:36px;height:36px">{{ mb_substr($personName($comment->author), 0, 1) }}</span>
                                <div class="bubble">
                                    <div class="who">
                                        <b>{{ $personName($comment->author) }}</b>
                                        @if ($b)<span class="role-tag {{ $b[0] }}">{{ $b[1] }}</span>@endif
                                        @if ($accepted)<span class="tag ok"><i class="fas fa-check-circle" aria-hidden="true"></i> {{ __('ចម្លើយល្អបំផុត') }}</span>@endif
                                        @if ($comment->status === 'hidden')<span class="tag bad"><i class="fas fa-eye-slash" aria-hidden="true"></i> {{ __('បានលាក់') }}</span>@endif
                                        @if ($comment->open_reports_count)<span class="tag bad"><i class="fas fa-flag" aria-hidden="true"></i> {{ $comment->open_reports_count }}</span>@endif
                                        @if ($comment->parent_comment_id && $comment->parent)
                                            <span class="reply-to"><i class="fas fa-share" aria-hidden="true"></i> {{ __('ឆ្លើយទៅ') }} {{ $personName($comment->parent->author) }}</span>
                                        @endif
                                        <span class="lms-muted" style="font-size:12px" title="{{ $comment->created_at->format('d/m/Y H:i') }}">{{ $comment->created_at->diffForHumans() }}</span>
                                    </div>
                                    <div class="text">{{ $comment->body }}</div>
                                    <div class="tools">
                                        @if ($canReply && $comment->status === 'published')
                                            <button type="button" class="btn btn-link" data-reply-toggle="{{ $comment->discussion_comment_id }}"><i class="fas fa-reply" aria-hidden="true"></i> {{ __('ឆ្លើយ') }}</button>
                                        @endif
                                        @if ($canResolve && $comment->status === 'published')
                                            <form method="POST" action="{{ route('discussions.resolve', $post) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="solved" value="1">
                                                <input type="hidden" name="accepted_comment_id" value="{{ $accepted ? '' : $comment->discussion_comment_id }}">
                                                <button type="submit" class="btn btn-link"><i class="fas fa-check-circle {{ $accepted ? 'text-success' : '' }}" aria-hidden="true"></i> {{ $accepted ? __('ដកចម្លើយល្អបំផុត') : __('ជ្រើសជាចម្លើយល្អបំផុត') }}</button>
                                            </form>
                                        @endif
                                        @if ($canModerate)
                                            <form method="POST" action="{{ route('discussions.comments.update', $comment) }}" class="d-inline">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $comment->status === 'hidden' ? 'published' : 'hidden' }}">
                                                <button type="submit" class="btn btn-link"><i class="fas {{ $comment->status === 'hidden' ? 'fa-eye' : 'fa-eye-slash' }}" aria-hidden="true"></i> {{ $comment->status === 'hidden' ? __('បង្ហាញវិញ') : __('លាក់') }}</button>
                                            </form>
                                        @endif
                                        @if (Gate::allows('delete', $comment))
                                            <form method="POST" action="{{ route('discussions.comments.destroy', $comment) }}" class="d-inline" onsubmit="return confirm(@js(__('លុបមតិនេះ? (Delete this reply?)')))">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-link text-danger"><i class="fas fa-trash" aria-hidden="true"></i> {{ __('លុប') }}</button>
                                            </form>
                                        @endif
                                        @if ($me && $comment->user_id !== $me->id && Gate::allows('report', $comment))
                                            <button type="button" class="btn btn-link" data-report="{{ $comment->discussion_comment_id }}" data-toggle="modal" data-target="#reportModal"><i class="far fa-flag" aria-hidden="true"></i> {{ __('រាយការណ៍') }}</button>
                                        @endif
                                    </div>
                                    @if ($canReply && $comment->status === 'published')
                                        <form method="POST" action="{{ route('discussions.reply', $post) }}" class="inline-reply" id="reply-form-{{ $comment->discussion_comment_id }}">
                                            @csrf
                                            <input type="hidden" name="parent_comment_id" value="{{ $comment->discussion_comment_id }}">
                                            <label class="sr-only" for="reply-{{ $comment->discussion_comment_id }}">{{ __('ឆ្លើយទៅ') }} {{ $personName($comment->author) }}</label>
                                            <textarea name="body" id="reply-{{ $comment->discussion_comment_id }}" rows="2" class="form-control" required minlength="2" maxlength="5000" placeholder="{{ __('ឆ្លើយទៅ') }} {{ $personName($comment->author) }}…"></textarea>
                                            <div class="d-flex justify-content-end mt-2" style="gap:6px">
                                                <button type="button" class="btn btn-light btn-sm" data-reply-toggle="{{ $comment->discussion_comment_id }}">{{ __('បោះបង់') }}</button>
                                                <button type="submit" class="btn-lms" style="height:34px"><i class="fas fa-paper-plane" aria-hidden="true"></i> {{ __('ផ្ញើ') }}</button>
                                            </div>
                                        </form>
                                    @endif
                                </div>
                            </div>
                            @if ($loop->index > 0 && $loop->last)</div>@endif
                        @endforeach
                    @empty
                        <div class="lms-empty" style="padding:24px"><i class="fas fa-comment-dots" aria-hidden="true"></i>{{ __('មិនទាន់មានចម្លើយទេ — ជួយឆ្លើយជាមុនសិន!') }}</div>
                    @endforelse
                </div>
                @if ($canReply)
                    <form method="POST" action="{{ route('discussions.reply', $post) }}" class="lms-card-body" style="border-top:1px solid #f1f5f9">
                        @csrf
                        <label for="reply" style="font-weight:700;font-size:13px">{{ __('ឆ្លើយតប') }}</label>
                        <textarea name="body" id="reply" rows="3" class="form-control @error('body') is-invalid @enderror" required minlength="2" maxlength="5000" placeholder="{{ __('សរសេរចម្លើយរបស់អ្នក…') }}">{{ old('body') }}</textarea>
                        @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="d-flex justify-content-end mt-2"><button type="submit" class="btn-lms"><i class="fas fa-paper-plane" aria-hidden="true"></i> {{ __('ផ្ញើ') }}</button></div>
                    </form>
                @elseif ($post->is_locked)
                    <div class="lms-card-body lms-muted" style="border-top:1px solid #f1f5f9"><i class="fas fa-lock" aria-hidden="true"></i> {{ __('ការពិភាក្សានេះត្រូវបានចាក់សោ។') }}</div>
                @endif
            </section>
        </div>

        <aside class="lms-card" aria-label="Thread details">
            <div class="lms-card-head"><h3><i class="fas fa-info-circle text-primary mr-1" aria-hidden="true"></i> {{ __('ព័ត៌មាន') }}</h3></div>
            <div class="lms-card-body">
                <div class="lms-muted" style="font-size:12px">{{ __('វគ្គសិក្សា') }}</div>
                <div style="font-weight:700">{{ $post->course?->course_code }} — {{ $post->course?->course_name }}</div>
                @if ($post->lesson)
                    <div class="lms-muted mt-3" style="font-size:12px">{{ __('មេរៀន') }}</div>
                    <div style="font-weight:600">{{ $post->lesson->title }}</div>
                @endif
                <div class="lms-muted mt-3" style="font-size:12px">{{ __('សកម្មភាពចុងក្រោយ') }}</div>
                <div>{{ ($post->last_activity_at ?? $post->created_at)->format('d/m/Y H:i') }}</div>

                @if ($canResolve)
                    <hr>
                    <form method="POST" action="{{ route('discussions.resolve', $post) }}">
                        @csrf
                        <input type="hidden" name="solved" value="{{ $post->isResolved() ? 0 : 1 }}">
                        <input type="hidden" name="accepted_comment_id" value="{{ $post->isResolved() ? '' : $post->accepted_comment_id }}">
                        <button type="submit" class="btn-lms-soft w-100 justify-content-center"><i class="fas {{ $post->isResolved() ? 'fa-undo' : 'fa-check' }} text-success" aria-hidden="true"></i> {{ $post->isResolved() ? __('បើកសំណួរម្តងទៀត') : __('សម្គាល់ថាបានដោះស្រាយ') }}</button>
                    </form>
                @endif

                @if ($canModerate)
                    <hr>
                    <div class="lms-muted mb-2" style="font-size:12px">{{ __('គ្រប់គ្រង (Moderation)') }}</div>
                    <form method="POST" action="{{ route('discussions.update', $post) }}" class="side-actions">
                        @csrf @method('PATCH')
                        <button type="submit" name="action" value="{{ $post->is_pinned ? 'unpin' : 'pin' }}" class="btn-lms-soft"><i class="fas fa-thumbtack text-success" aria-hidden="true"></i> {{ $post->is_pinned ? __('ដកការខ្ទាស់') : __('ខ្ទាស់នៅខាងលើ') }}</button>
                        <button type="submit" name="action" value="{{ $post->is_locked ? 'unlock' : 'lock' }}" class="btn-lms-soft"><i class="fas {{ $post->is_locked ? 'fa-lock-open' : 'fa-lock' }} text-secondary" aria-hidden="true"></i> {{ $post->is_locked ? __('ដោះសោ') : __('ចាក់សោ (បិទការឆ្លើយ)') }}</button>
                        <button type="submit" name="action" value="{{ $post->status === 'hidden' ? 'publish' : 'hide' }}" class="btn-lms-soft"><i class="fas {{ $post->status === 'hidden' ? 'fa-eye' : 'fa-eye-slash' }} text-warning" aria-hidden="true"></i> {{ $post->status === 'hidden' ? __('បង្ហាញវិញ') : __('លាក់ពីនិស្សិត') }}</button>
                    </form>
                @endif
                @if (Gate::allows('delete', $post))
                    <form method="POST" action="{{ route('discussions.destroy', $post) }}" class="mt-2" onsubmit="return confirm(@js(__('លុបការពិភាក្សា និងចម្លើយទាំងអស់? (Delete the thread and all replies?)')))">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-lms-soft w-100 justify-content-center"><i class="fas fa-trash text-danger" aria-hidden="true"></i> {{ __('លុបការពិភាក្សា') }}</button>
                    </form>
                @endif
            </div>
        </aside>
    </div>
</div>

<div class="modal fade" id="reportModal" tabindex="-1" role="dialog" aria-labelledby="reportTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('discussions.report', $post) }}" class="modal-content forum-modal">
            @csrf
            <input type="hidden" name="comment_id" id="report_comment_id" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="reportTitle"><i class="fas fa-flag text-danger mr-1" aria-hidden="true"></i> {{ __('រាយការណ៍ខ្លឹមសារមិនសមរម្យ') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <fieldset>
                    <legend class="sr-only">{{ __('មូលហេតុ') }}</legend>
                    @foreach ($reasons as $value => $label)
                        <div class="custom-control custom-radio mb-2">
                            <input type="radio" class="custom-control-input" id="reason_{{ $value }}" name="reason" value="{{ $value }}" required>
                            <label class="custom-control-label" for="reason_{{ $value }}">{{ __($label) }}</label>
                        </div>
                    @endforeach
                </fieldset>
                <label for="report_details" class="mt-2">{{ __('ព័ត៌មានបន្ថែម') }}</label>
                <textarea name="details" id="report_details" rows="3" class="form-control" maxlength="1000" placeholder="{{ __('ចាំបាច់ប្រសិនបើជ្រើស «ផ្សេងៗ»') }}"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('បោះបង់') }}</button>
                <button type="submit" class="btn btn-danger"><i class="fas fa-flag" aria-hidden="true"></i> {{ __('រាយការណ៍') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-reply-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.getElementById('reply-form-' + btn.getAttribute('data-reply-toggle'));
            if (!form) return;
            form.classList.toggle('open');
            if (form.classList.contains('open')) form.querySelector('textarea').focus();
        });
    });
    document.querySelectorAll('[data-report]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('report_comment_id').value = btn.getAttribute('data-report') || '';
        });
    });
</script>
@endpush
